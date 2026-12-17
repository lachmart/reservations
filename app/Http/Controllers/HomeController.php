<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\PriceText;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** The sets shown on the homepage, one per typical event, in this order. */
    private const HOME_SETS = ['set-proslovy-a-hudba', 'set-dj-party', 'set-svatebni-obrad', 'set-ziva-kapela'];

    /** Sections that get a photo tile; the rest are listed as plain links. */
    private const MAIN_SECTIONS = ['sety', 'zvuk', 'svetla', 'stage'];

    public function index(): View
    {
        // Four ready-made sets: the hand-picked ones first, topped up with other
        // sets (photographed, then most valuable) when some are missing.
        $sets = Product::query()
            ->available()
            ->whereHas('bundleItems')
            ->with(['category.parent', 'media', 'bundleItems.media', 'bundleItems.category'])
            ->withCount('media')
            ->orderByDesc('media_count')
            ->orderByDesc('price_per_day')
            ->get()
            ->sortBy(function (Product $p) {
                $pos = array_search($p->slug, self::HOME_SETS, true);

                return $pos === false ? count(self::HOME_SETS) : $pos;
            })
            ->take(4)
            ->values();

        // The sections in menu order (counting their subcategories). The main
        // ones get a tile with a representative photo, the others a text link.
        [$categories, $moreCategories] = Category::menu()
            ->partition(fn (Category $c) => in_array($c->slug, self::MAIN_SECTIONS, true));
        $categories = $categories->values()->map(function (Category $c) {
            $c->sample_images = $this->categoryImages($c);
            $c->sample_image = $c->sample_images[0] ?? null;

            return $c;
        });
        $moreCategories = $moreCategories->values();

        // FAQ answers name prices as {cena:…}/{doprava:…}, filled from the price list.
        $faq = PriceText::faq(config('seo.faq', []), 'a');

        // Gear with a PDF manual, linked from "Jak to probíhá" (only where one exists).
        $manuals = Product::query()->available()
            ->whereHas('media', fn ($q) => $q->where('collection_name', 'manuals'))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('home', compact('sets', 'categories', 'moreCategories', 'faq', 'manuals'));
    }

    /**
     * Hand-picked products that best show off each category on the homepage tiles
     * (first = the large hero image). Missing or photo-less slugs are skipped.
     */
    private const CATEGORY_SHOWCASE = [
        'sety' => ['set-ziva-kapela', 'set-dj-party', 'set-svatebni-obrad'],
        'zvuk' => ['nexo-ps15r2-2000w-1x151x3', 'allenheath-sq5-case', 'shure-sm58'],
        'svetla' => ['cameo-thunderwash-600-rgbw', 'varytec-theatre-spot-6501000-fresnel', 'chauvet-proffesional-amhaze-whisper-2000w'],
    ];

    /**
     * Up to three photo URLs for a category tile: the curated showcase first, then
     * topped up with the most valuable photographed products of distinct kinds
     * (so we don't show three microphones or seven lengths of the same cable).
     * Sets without a photo of their own show their main component.
     *
     * @return list<string>
     */
    private function categoryImages(Category $category): array
    {
        $products = Product::inCategory($category)
            ->available()
            ->with(['media', 'category.parent', 'bundleItems.media'])
            ->orderByDesc('price_per_day')
            ->get()
            ->filter(fn (Product $p) => $p->displayImage());

        $showcase = self::CATEGORY_SHOWCASE[$category->slug] ?? [];
        $ordered = $products->sortBy(function (Product $p) use ($showcase) {
            $pos = array_search($p->slug, $showcase, true);

            return $pos === false ? count($showcase) : $pos;
        })->values();

        $urls = [];
        $kinds = [];
        foreach ($ordered as $p) {
            $kind = $p->placeholderKind();
            $url = $p->cardImageUrl();
            if (in_array($url, $urls, true) || (! in_array($p->slug, $showcase, true) && in_array($kind, $kinds, true))) {
                continue;
            }
            $urls[] = $url;
            $kinds[] = $kind;
            if (count($urls) === 3) {
                break;
            }
        }

        return $urls;
    }
}
