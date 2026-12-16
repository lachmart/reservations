<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The basic conference set: two Opera 12 on stands, the ZEDi-8 mixer and three
 * wireless handheld mics (Sennheiser + AKG dual), with cables and power. Parts
 * 1 890 Kč, the set 1 590 Kč. It is the sound-only base; the complete set adds
 * lights in the company colours. Does nothing without the catalog; safe to re-run.
 */
return new class extends Migration
{
    private const SLUG = 'set-konference-zaklad';

    private const COMPONENTS = [
        'dB Technologies Opera 12' => 2,
        'Konig&Meyer 21450 black' => 2,
        'Allen&Heath ZEDi-8' => 1,
        'Sennheiser XSW 2-835 B' => 1,
        'AKG WMS40 Mini Dual' => 1,
        'XLR - XLR (Sommer cable + Neutrik) - 10m' => 2,
        'Titanex 3G1,5 H07RN-F, vidlice Legrand, PES ABB 4.zás, délka 10m' => 2,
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
                'name' => 'Set Konference základ (2 bedny, 3 bezdrátové mikrofony)',
                'description' => "Základní ozvučení konference, školení nebo firemní prezentace: dvě aktivní bedny dB Technologies Opera 12 na stativech, mixpult Allen&Heath ZEDi-8 a tři bezdrátové ruční mikrofony (Sennheiser XSW 2-835 a dvojitý AKG WMS40 Mini), s kabely a prodlužovačkami. Zvuk z notebooku pustíte přes mixpult, kabel k němu přibalíme. Stačí na sál zhruba do 150 lidí.\n\nJe to základ: zvuk a mikrofony. Chcete i světlo na řečníka a sál nasvícený ve firemních barvách? Vezměte rovnou Set Konference komplet. Instalaci a obsluhu po celou akci naceníme zvlášť.",
                'category_id' => $sety->id,
                'price_per_day' => 1590,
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
