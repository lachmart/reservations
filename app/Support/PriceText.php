<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Prices in hand-written texts (the FAQ answers in config/seo.php and
 * config/landing.php) come from the price list, so they can't drift from it:
 * {cena:set-dj-party} is that product's price per day from the catalogue,
 * {doprava:olomouc} that delivery zone's price from config/contact.php, both
 * written the Czech way, "1 390 Kč" with non-breaking spaces.
 */
class PriceText
{
    private const TOKEN = '/\{(cena|doprava):([a-z0-9-]+)\}/';

    /**
     * FAQ items with the prices in their answers filled in ($answer is the
     * answer's key: 'a' in config/seo.php, 1 in config/landing.php). An item
     * whose price can't be found is left out, see fill().
     */
    public static function faq(iterable $items, string|int $answer): array
    {
        $items = collect($items);
        $prices = self::prices($items->pluck($answer)->all());

        return $items
            ->map(function ($item) use ($answer, $prices) {
                $text = self::fill($item[$answer], $prices);
                if ($text === null) {
                    return null;
                }
                $item[$answer] = $text;

                return $item;
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The text with its prices filled in, or null when one can't be (the
     * product is gone, unpriced or out of stock, or the zone has no price):
     * better leave the answer out than show a wrong or half-empty price.
     */
    public static function fill(string $text, ?Collection $prices = null): ?string
    {
        $prices ??= self::prices([$text]);
        $missing = [];

        $filled = preg_replace_callback(self::TOKEN, function (array $t) use ($prices, &$missing) {
            $price = $t[1] === 'cena'
                ? $prices->get($t[2])
                : config("contact.delivery_zones.{$t[2]}.price");

            if ($price === null) {
                $missing[] = $t[0];

                return $t[0];
            }

            return self::czk($price);
        }, $text);

        if ($missing) {
            Log::warning('Text with prices left out, no price for '.implode(', ', $missing).': '.mb_substr($text, 0, 80));

            return null;
        }

        return $filled;
    }

    /** "1 390 Kč", with non-breaking spaces. */
    public static function czk(int|float|string $price): string
    {
        return number_format((float) $price, 0, ',', "\u{00A0}")."\u{00A0}Kč";
    }

    /** Price per day of every product the texts name, by slug, in one query. */
    private static function prices(array $texts): Collection
    {
        preg_match_all(self::TOKEN, implode("\n", $texts), $m, PREG_SET_ORDER);
        $slugs = collect($m)->filter(fn ($t) => $t[1] === 'cena')->pluck(2)->unique()->values();

        return $slugs->isEmpty()
            ? collect()
            : Product::query()->available()->whereIn('slug', $slugs)->pluck('price_per_day', 'slug');
    }
}
