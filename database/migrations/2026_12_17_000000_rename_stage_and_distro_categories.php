<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Plain Czech names for two sections: "Stage" is "Pódiová technika" and
 * "Distro" is "Elektro a rozvody". The slugs, and so the URLs, stay. Only a
 * name still at the old value changes, so a rename made in the admin stays.
 */
return new class extends Migration
{
    private const NAMES = [
        'stage' => ['Stage', 'Pódiová technika'],
        'distro' => ['Distro', 'Elektro a rozvody'],
    ];

    public function up(): void
    {
        foreach (self::NAMES as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('name', $old)->update(['name' => $new, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (self::NAMES as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('name', $new)->update(['name' => $old, 'updated_at' => now()]);
        }
    }
};
