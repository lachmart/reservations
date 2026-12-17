<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The term the visitor picked, kept in the session cart for the whole site.
 *
 * The form fields are the event days, first_day and last_day (both included);
 * the cart keeps the stored interval (start_date, end_date: midnight to
 * midnight after the last day, see Term) and marks it with 'term' => 2.
 *
 * A cart from before event days has no mark: its end was the return day, so a
 * Saturday party and a Saturday–Sunday one looked the same. Such a cart loses
 * its term, keeps its items, and the page asks for the days again.
 */
final class CartTerm
{
    private const VERSION = 2;

    /** The term in the request's first_day / last_day, or null. */
    public static function fromRequest(Request $request): ?Term
    {
        return Term::tryFromDays($request->input('first_day'), $request->input('last_day'));
    }

    /** The cart's term, or null (none, or an old one that has to be picked again). */
    public static function current(Request $request): ?Term
    {
        $cart = $request->session()->get('cart', []);
        if (empty($cart['start_date']) || empty($cart['end_date'])) {
            return null;
        }

        if (($cart['term'] ?? null) !== self::VERSION) {
            $cart['start_date'] = null;
            $cart['end_date'] = null;
            $request->session()->put('cart', $cart);
            $request->session()->now('term_reconfirm', true);

            return null;
        }

        return Term::tryFromInterval($cart['start_date'], $cart['end_date']);
    }

    /** Remember the term for the cart and the rest of the site. */
    public static function remember(Request $request, Term $term): void
    {
        $cart = $request->session()->get('cart', []);
        $cart['start_date'] = $term->startString();
        $cart['end_date'] = $term->endString();
        $cart['term'] = self::VERSION;
        $request->session()->put('cart', $cart);
    }

    /**
     * Validation for the term fields: event days from tomorrow on (a rental for
     * today is arranged by phone), the last day not before the first.
     */
    public static function rules(): array
    {
        return [
            'first_day' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.self::earliest()],
            'last_day' => ['required', 'date_format:Y-m-d', 'after_or_equal:first_day'],
        ];
    }

    public static function messages(): array
    {
        return [
            'first_day.required' => 'Vyberte den akce.',
            'last_day.required' => 'Vyberte poslední den akce.',
            'first_day.date_format' => 'Den akce není platné datum.',
            'last_day.date_format' => 'Poslední den akce není platné datum.',
            'first_day.after_or_equal' => 'Online lze rezervovat od zítřka. Na dnešek nám prosím zavolejte.',
            'last_day.after_or_equal' => 'Poslední den akce nemůže být před prvním.',
        ];
    }

    /** The first day that can be booked online, "Y-m-d" in Czech time. */
    public static function earliest(): string
    {
        return now(LocalTime::ZONE)->addDay()->toDateString();
    }
}
