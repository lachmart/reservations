<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ItemsUnavailable;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ReservationBooking;
use App\Support\CartTerm;
use App\Support\Term;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    protected function getCart(Request $request): array
    {
        // Drops a term from before event days (see CartTerm) before anything reads it.
        CartTerm::current($request);

        $cart = $request->session()->get('cart', [
            'start_date' => null,
            'end_date' => null,
            'items' => [], // [ product_id => amount ]
            'bundles' => [], // [ bundle_product_id => amount ]
        ]);
        $cart['items'] = $cart['items'] ?? [];
        $cart['bundles'] = $cart['bundles'] ?? [];
        return $cart;
    }

    protected function putCart(Request $request, array $cart): void
    {
        $request->session()->put('cart', $cart);
    }

    public function index(Request $request): JsonResponse
    {
        $cart = $this->getCart($request);

        $productIds = array_keys($cart['items'] ?: []);
        $bundleIds = array_keys($cart['bundles'] ?: []);
        $allIds = array_unique(array_merge($productIds, $bundleIds));
        $products = Product::whereIn('id', $allIds)->with('bundleItems')->get()->keyBy('id');

        $term = CartTerm::current($request);
        $days = $term?->days();

        $items = [];
        $total = 0.0;

        foreach ($cart['bundles'] as $id => $qty) {
            $product = $products[$id] ?? null;
            if (!$product) continue;

            $subtotal = $product->price_per_day * $qty * ($days ?: 1);
            $total += $subtotal;

            $items[] = [
                'id' => $id,
                'name' => $product->name,
                'type' => 'bundle',
                'quantity' => $qty,
                'price_per_day' => (float)$product->price_per_day,
                'subtotal' => (float)$subtotal,
            ];
        }

        foreach ($cart['items'] as $id => $qty) {
            $product = $products[$id] ?? null;
            if (!$product) continue;

            $subtotal = $product->price_per_day * $qty * ($days ?: 1);
            $total += $subtotal;

            $items[] = [
                'id' => $id,
                'name' => $product->name,
                'type' => 'product',
                'quantity' => $qty,
                'price_per_day' => (float)$product->price_per_day,
                'subtotal' => (float)$subtotal,
            ];
        }

        return response()->json([
            // The event days (both included) and the stored interval (end excluded).
            'first_day' => $term?->firstDay()->toDateString(),
            'last_day' => $term?->lastDay()->toDateString(),
            'start_date' => $term?->startString(),
            'end_date' => $term?->endString(),
            'days' => $days,
            'items' => $items,
            'total_price' => (float)$total,
        ]);
    }

    /**
     * The term: preferably the event days, first_day and last_day (both
     * included, billed per day). Older clients may still send an interval,
     * start_date and end_date with the end excluded, which is kept as given.
     */
    public function setDates(Request $request): JsonResponse
    {
        if ($request->hasAny(['first_day', 'last_day']) || ! $request->hasAny(['start_date', 'end_date'])) {
            $data = $request->validate(CartTerm::rules(), CartTerm::messages());
            $term = Term::fromDays($data['first_day'], $data['last_day']);
        } else {
            $data = $request->validate([
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after:start_date',
            ]);
            $term = Term::fromInterval($data['start_date'], $data['end_date']);
        }

        CartTerm::remember($request, $term);

        return response()->json([
            'message' => 'Dates updated',
            'first_day' => $term->firstDay()->toDateString(),
            'last_day' => $term->lastDay()->toDateString(),
            'days' => $term->days(),
            'cart' => $this->getCart($request),
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'amount' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $cart = $this->getCart($request);
        $amount = (int)$validated['amount'];

        $isBundle = $product->isBundle();
        $currentQty = $isBundle ? ($cart['bundles'][$product->id] ?? 0) : ($cart['items'][$product->id] ?? 0);
        $available = $product->available_quantity ?? $product->stock;

        // If dates are set, use more precise availability (especially for bundles)
        if (!empty($cart['start_date']) && !empty($cart['end_date'])) {
            if ($isBundle) {
                foreach ($product->bundleItems as $child) {
                    $childAvailable = $child->availableForRange($cart['start_date'], $cart['end_date']);
                    $childInCart = $cart['items'][$child->id] ?? 0;
                    $needed = $child->pivot->amount * $amount;
                    if (($childInCart + $needed) > $childAvailable) {
                        return response()->json([
                            'message' => "Bundle cannot be added – component '{$child->name}' is not available in requested amount (available {$childAvailable} pcs, already in cart indirectly {$childInCart} pcs)."
                        ], 422);
                    }
                }
            } else {
                $rangeAvailable = $product->availableForRange($cart['start_date'], $cart['end_date']);
                if (($currentQty + $amount) > $rangeAvailable) {
                    return response()->json([
                        'message' => "Cannot add – for selected term there are {$rangeAvailable} pcs available, you already have {$currentQty} pcs in cart."
                    ], 422);
                }
            }
        } else {
            // Without dates, just basic stock validation (if not null)
            if ($available !== null && ($currentQty + $amount) > $available) {
                return response()->json([
                    'message' => "Cannot add – available quantity is {$available} pcs, you already have {$currentQty} pcs in cart."
                ], 422);
            }
        }

        if ($product->isBundle()) {
            $cart['bundles'][$product->id] = ($cart['bundles'][$product->id] ?? 0) + $amount;
        } else {
            $cart['items'][$product->id] = ($cart['items'][$product->id] ?? 0) + $amount;
        }

        $this->putCart($request, $cart);

        return response()->json(['message' => 'Product added to cart', 'cart' => $cart]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:0',
        ]);

        $cart = $this->getCart($request);
        $amount = (int)$validated['amount'];

        $isBundle = $product->isBundle();
        $available = $product->available_quantity ?? $product->stock;

        if (!empty($cart['start_date']) && !empty($cart['end_date'])) {
            if ($isBundle) {
                // For bundle, we must simulate how many items would be in cart after change
                $oldAmount = $cart['bundles'][$product->id] ?? 0;
                $diff = $amount - $oldAmount;
                foreach ($product->bundleItems as $child) {
                    $childAvailable = $child->availableForRange($cart['start_date'], $cart['end_date']);
                    $childInCart = $cart['items'][$child->id] ?? 0;
                    $neededDiff = $child->pivot->amount * $diff;
                    if (($childInCart + $neededDiff) > $childAvailable) {
                        return response()->json([
                            'message' => "Bundle cannot be updated – component '{$child->name}' would exceed availability (available {$childAvailable} pcs)."
                        ], 422);
                    }
                }
            } else {
                $rangeAvailable = $product->availableForRange($cart['start_date'], $cart['end_date']);
                if ($amount > $rangeAvailable) {
                    return response()->json([
                        'message' => "Maximum quantity for selected term is {$rangeAvailable} pcs."
                    ], 422);
                }
            }
        } else {
            if ($available !== null && $amount > $available) {
                return response()->json([
                    'message' => "Maximum quantity is {$available} pcs."
                ], 422);
            }
        }

        if ($product->isBundle()) {
            if ($amount <= 0) {
                unset($cart['bundles'][$product->id]);
            } else {
                $cart['bundles'][$product->id] = $amount;
            }
        } else {
            if ($amount <= 0) {
                unset($cart['items'][$product->id]);
            } else {
                $cart['items'][$product->id] = $amount;
            }
        }

        $this->putCart($request, $cart);

        return response()->json(['message' => 'Cart updated', 'cart' => $cart]);
    }

    public function remove(Request $request, Product $product): JsonResponse
    {
        $cart = $this->getCart($request);

        unset($cart['items'][$product->id]);
        unset($cart['bundles'][$product->id]);

        $this->putCart($request, $cart);

        return response()->json(['message' => 'Product removed from cart', 'cart' => $cart]);
    }

    public function clear(Request $request): JsonResponse
    {
        $request->session()->forget('cart');
        return response()->json(['message' => 'Cart cleared']);
    }

    /**
     * Book the cart through ReservationBooking, like the web cart: the same
     * availability check, price (per event day) and e-mails.
     */
    public function checkout(Request $request, ReservationBooking $booking): JsonResponse
    {
        $cart = $this->getCart($request);

        if (empty($cart['items']) && empty($cart['bundles'])) {
            return response()->json(['error' => 'Cart is empty'], 422);
        }

        $term = CartTerm::current($request);
        if (! $term) {
            return response()->json(['error' => 'Dates not set'], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'note' => 'nullable|string|max:1000',
        ]);

        // This cart keeps bundles apart from single units; the booking wants
        // every physical unit, bundle contents included (see ReservationBooking).
        $items = array_map('intval', $cart['items']);
        foreach (Product::with('bundleItems')->whereIn('id', array_keys($cart['bundles']))->get() as $bundle) {
            foreach ($bundle->bundleItems as $child) {
                $items[$child->id] = ($items[$child->id] ?? 0) + (int) $child->pivot->amount * (int) $cart['bundles'][$bundle->id];
            }
        }

        try {
            $reservation = $booking->book($validated, $term->startString(), $term->endString(), $items, array_map('intval', $cart['bundles']), 'api');
        } catch (ItemsUnavailable $e) {
            return response()->json(['error' => 'Some items are not available in the requested amount for this term.', 'shortages' => $e->shortages], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Failed to create reservation.'], 500);
        }

        $request->session()->forget('cart');
        $booking->notify($reservation);

        return response()->json([
            'message' => 'Reservation created successfully',
            'reservation_id' => $reservation->id,
            'days' => $term->days(),
            'price' => (float) $reservation->price,
        ], 201);
    }
}
