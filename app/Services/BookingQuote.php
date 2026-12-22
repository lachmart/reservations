<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Term;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * What a selection would cost and whether it is free, without saving anything.
 *
 * Feeds the booking card in Claude (see App\Mcp\Resources\BookingApp). Prices and
 * availability follow the same rules as ReservationBooking::book(), so the card
 * never promises something the booking then refuses.
 */
class BookingQuote
{
    /**
     * @param  array<int, array{product_id:int, quantity:int}>  $lines
     * @param  array  $details  delivery_zone, event_place, event_type
     *
     * @throws InvalidArgumentException when a product doesn't exist
     */
    public static function make(array $lines, ?Term $term, array $details = []): array
    {
        $quantities = [];
        foreach ($lines as $line) {
            $id = (int) $line['product_id'];
            $quantities[$id] = ($quantities[$id] ?? 0) + (int) $line['quantity'];
        }

        // Physical units needed, sets expanded; also refuses unknown products.
        $selection = ReservationBooking::selectionFromLines($lines);

        $products = Product::with(['bundleItems.media', 'media'])
            ->whereIn('id', array_keys($quantities))
            ->get()
            ->keyBy('id');

        $units = $products->merge($products->flatMap->bundleItems)->keyBy('id');
        $stock = $units->map(fn (Product $p) => max(0, (int) $p->stock));
        $free = $term
            ? $units->map(fn (Product $p) => $p->availableForRange($term->startString(), $term->endString()))
            : $stock;

        $items = [];
        foreach ($quantities as $id => $quantity) {
            $items[] = self::item($products[$id], $quantity, $selection['items'], $stock, $free, $term !== null);
        }

        // Like the cart, start with the first zone.
        $zones = ReservationBooking::deliveryZones();
        $zone = $details['delivery_zone'] ?? array_key_first($zones);
        $deliveryPrice = ReservationBooking::delivery(['delivery_zone' => $zone])['delivery_price'];
        $rental = $term ? ReservationBooking::price($selection['items'], $selection['bundles'], $term->days()) : null;

        return [
            'term' => $term ? [
                'first_day' => $term->firstDay()->toDateString(),
                'last_day' => $term->lastDay()->toDateString(),
                'days' => $term->days(),
                'days_label' => $term->daysLabel(),
                'label' => $term->label(),
            ] : null,
            'items' => $items,
            'rental_price' => $rental,
            'delivery_zone' => $zone,
            'delivery_price' => $deliveryPrice,
            'total' => $term ? $rental + ($deliveryPrice ?? 0) : null,
            'currency' => 'CZK',
            'zones' => collect($zones)->map(fn (array $z, string $key) => ['key' => $key] + $z)->values()->all(),
            'event_types' => ReservationBooking::EVENT_TYPES,
            'event_place' => $details['event_place'] ?? null,
            'event_type' => $details['event_type'] ?? null,
            'contact' => ['phone' => config('contact.phone'), 'email' => config('contact.email')],
            'can_book' => $term !== null && ! in_array(true, array_column($items, 'short'), true),
        ];
    }

    /**
     * @param  array<int,int>  $needed  units needed by the whole selection
     * @param  Collection<int,int>  $stock
     * @param  Collection<int,int>  $free
     */
    private static function item(Product $product, int $quantity, array $needed, Collection $stock, Collection $free, bool $hasTerm): array
    {
        $isBundle = $product->bundleItems->isNotEmpty();

        // Units one piece of this row takes: itself, or the parts of the set.
        $parts = $isBundle
            ? $product->bundleItems->mapWithKeys(fn (Product $c) => [$c->id => max(1, (int) $c->pivot->amount)])
            : collect([$product->id => 1]);

        $whole = fn (Collection $pool): int => (int) $parts->map(fn (int $amount, int $id) => intdiv($pool[$id], $amount))->min();

        return [
            'product_id' => $product->id,
            'name' => $product->name,
            'url' => $product->slug ? route('products.show', $product) : null,
            'image' => ($image = $product->cardImageUrl()) ? url($image) : null,
            'price_per_day' => is_null($product->price_per_day) ? null : (float) $product->price_per_day,
            'quantity' => $quantity,
            'stock' => $whole($stock),
            'available' => $hasTerm ? $whole($free) : null,
            'short' => $parts->keys()->contains(fn (int $id) => ($needed[$id] ?? 0) > $free[$id]),
            'is_bundle' => $isBundle,
            'components' => $isBundle
                ? $product->bundleItems->map(fn (Product $c) => ['name' => $c->name, 'quantity' => (int) $c->pivot->amount])->values()->all()
                : [],
        ];
    }
}
