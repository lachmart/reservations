<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/**
 * The DJ set's description names its lights, like the Živá kapela set does
 * since the Cameo Flat Pro 12 replaced the Fractal PARs. Only that phrase
 * changes; other admin edits stay. Does nothing without the set.
 */
return new class extends Migration
{
    public function up(): void
    {
        $set = Product::where('slug', 'set-dj-party')->first();
        if (! $set || str_contains((string) $set->description, 'LED světla Cameo')) {
            return;
        }

        $set->fill([
            'description' => str_replace('a dvě LED světla,', 'a dvě LED světla Cameo,', (string) $set->description),
        ])->save();
    }

    public function down(): void
    {
        $set = Product::where('slug', 'set-dj-party')->first();
        $set?->fill([
            'description' => str_replace('a dvě LED světla Cameo,', 'a dvě LED světla,', (string) $set->description),
        ])->save();
    }
};
