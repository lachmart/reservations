<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Roughly how many guests the event has, if the visitor says (optional). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('enquiries', 'guests')) {
            return;
        }
        Schema::table('enquiries', function (Blueprint $table) {
            $table->unsignedInteger('guests')->nullable()->after('event_place');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('enquiries', 'guests')) {
            Schema::table('enquiries', function (Blueprint $table) {
                $table->dropColumn('guests');
            });
        }
    }
};
