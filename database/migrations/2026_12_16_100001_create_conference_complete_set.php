<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The complete conference set: everything in the basic set, plus eight Cameo
 * Flat Pro 12 RGBWA to light the walls or stage in the company colours, two
 * Varytec LED Studio 150 on stands as white light on the speaker, and three
 * more power cables. Parts 4 220 Kč, the set 3 590 Kč.
 *
 * The Cameo lights come from 2026_12_16_000000_cameo_flat_pro_12_replaces_fractal
 * (the Fractal PARs renamed), which runs first. Does nothing without the
 * catalog; safe to re-run.
 */
return new class extends Migration
{
    private const SLUG = 'set-konference-komplet';

    private const COMPONENTS = [
        'dB Technologies Opera 12' => 2,
        'Konig&Meyer 21450 black' => 2,
        'Allen&Heath ZEDi-8' => 1,
        'Sennheiser XSW 2-835 B' => 1,
        'AKG WMS40 Mini Dual' => 1,
        'XLR - XLR (Sommer cable + Neutrik) - 10m' => 2,
        'Titanex 3G1,5 H07RN-F, vidlice Legrand, PES ABB 4.zás, délka 10m' => 5,
        'Cameo Flat Pro 12 RGBWA' => 8,
        'Varytec LED Studio 150 2900K' => 2,
        'Gravity LS TBTV 28' => 2,
    ];

    public function up(): void
    {
        $sety = Category::where('slug', 'sety')->first();
        $components = Product::whereIn('name', array_keys(self::COMPONENTS))->get()->keyBy('name');

        if (! $sety || $components->count() !== count(self::COMPONENTS)) {
            return;
        }

        DB::transaction(function () use ($sety, $components) {
            $stock = min(array_map(
                fn ($name, $qty) => intdiv((int) $components[$name]->stock, $qty),
                array_keys(self::COMPONENTS),
                self::COMPONENTS,
            ));

            $set = Product::firstOrCreate(['slug' => self::SLUG], [
                'name' => 'Set Konference komplet (zvuk + světla ve firemních barvách)',
                'description' => "Konference, firemní večer nebo prezentace i se světlem: celý Set Konference základ (dvě bedny Opera 12 na stativech, mixpult ZEDi-8 a tři bezdrátové mikrofony) a k tomu osm LED světel Cameo Flat Pro 12 RGBWA a dva bílé reflektory Varytec LED Studio 150 na stativech.\n\nSvětla Cameo nasvítí stěny sálu nebo pódium ve firemních barvách. Mají i bílou a jantarovou diodu, takže kromě sytých barev umí i jemnější a teplé odstíny. Barva se nastaví přímo na světle, žádný pult není potřeba. Reflektory Varytec svítí na řečníka, aby byl dobře vidět v sále i na fotkách.\n\nInstalaci, rozmístění světel a nastavení barev doporučujeme a naceníme zvlášť.",
                'category_id' => $sety->id,
                'price_per_day' => 3590,
                'stock' => max(1, $stock),
            ]);

            $set->bundleItems()->syncWithoutDetaching(collect(self::COMPONENTS)->mapWithKeys(
                fn ($qty, $name) => [$components[$name]->id => ['amount' => $qty]]
            )->all());
        });
    }

    public function down(): void
    {
        $set = Product::where('slug', self::SLUG)->first();
        if ($set) {
            $set->bundleItems()->detach();
            $set->delete();
        }
    }
};
