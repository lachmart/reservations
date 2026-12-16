<?php

use App\Models\Port;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The eight Fractal Lights 9x10W PARs are replaced by eight Cameo FLAT PRO 12
 * (first generation, CLPFLATPRO12: 12 × 10 W RGBWA, fanless). The product is
 * renamed in place, so the DJ and Živá kapela sets keep it and the old URL
 * redirects. It gets a price (the Fractals were listed at 0 Kč), a description
 * and the Cameo's connectors: powerCON in/out instead of IEC, DMX on 3- and
 * 5-pin XLR. Sets that name the Fractal lights now name Cameo. The set prices
 * stay. Does nothing without the product; safe to re-run.
 */
return new class extends Migration
{
    private const OLD_SLUG = 'fractal-lights-9x10w';

    private const NEW_SLUG = 'cameo-flat-pro-12-rgbwa';

    private const PORTS = [
        'xlr3-m' => ['XLR 3pin', 'male'],
        'xlr3-f' => ['XLR 3pin', 'female'],
        'xlr5-m' => ['XLR 5pin', 'male'],
        'xlr5-f' => ['XLR 5pin', 'female'],
        'powercon-in-m' => ['powerCON vstup (modrý)', 'male'],
        'powercon-out-m' => ['powerCON výstup (šedý)', 'male'],
    ];

    private const OLD_POWER = ['IEC C14 (napájení)', 'male'];

    public function up(): void
    {
        $light = Product::whereIn('slug', [self::OLD_SLUG, self::NEW_SLUG])->first();
        if (! $light) {
            return;
        }

        DB::transaction(function () use ($light) {
            $light->fill([
                'name' => 'Cameo Flat Pro 12 RGBWA',
                'slug' => self::NEW_SLUG,
                'price_per_day' => 200,
                'stock' => 8,
                'description' => '<p>Plochý LED PAR s dvanácti diodami 10 W RGBWA: k červené, zelené a modré má i bílou a jantarovou, takže umí syté barvy i příjemné teplé světlo na parket, pódium nebo výzdobu sálu. Nemá ventilátor, svítí úplně potichu.</p>'
                    .'<p>LED: 12 × 10 W RGBWA<br>Úhel svitu: 30°<br>Ovládání: DMX (2, 3, 5 nebo 8 kanálů) nebo samostatně: statická barva, přechody barev, na hudbu přes vestavěný mikrofon, master/slave<br>Příkon: 140 W<br>Napájení: powerCON vstup a výstup, další světlo zapojíte za ně<br>DMX: XLR 3pin i 5pin<br>Rozměry: 23 × 23 × 13,5 cm</p>',
            ])->save();

            $ports = collect(self::PORTS)->map(
                fn (array $port) => Port::firstOrCreate(['name' => $port[0], 'gender' => $port[1]])->id
            );
            $iec = Port::where('name', self::OLD_POWER[0])->where('gender', self::OLD_POWER[1])->value('id');
            if ($iec) {
                $light->ports()->detach($iec);
            }
            $light->ports()->syncWithoutDetaching($ports->mapWithKeys(fn ($id) => [$id => ['amount' => 1]])->all());

            // Only the light's name changes in the sets' texts; other admin edits stay.
            $light->bundles()->get()
                ->each(fn (Product $set) => $set->fill([
                    'description' => str_replace('LED světel Fractal', 'LED světel Cameo', (string) $set->description),
                ])->save());
        });
    }

    public function down(): void
    {
        $light = Product::where('slug', self::NEW_SLUG)->first();
        $light?->fill(['name' => 'Fractal Lights 9x10W', 'slug' => self::OLD_SLUG])->save();
    }
};
