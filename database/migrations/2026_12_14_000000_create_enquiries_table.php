<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enquiries ("poptávky") sent from the website form. reservation_id has no
 * foreign key on purpose: the live reservations table drifted from the
 * migrations, and a failed constraint would leave this migration half-done on
 * hosting without SSH. Reservation::deleted() clears the link instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('enquiries')) {
            return;
        }

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->date('event_date')->nullable();
            $table->string('event_type', 100)->nullable();
            $table->string('event_place')->nullable();
            $table->text('message');
            $table->string('page', 2048)->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('reservation_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
