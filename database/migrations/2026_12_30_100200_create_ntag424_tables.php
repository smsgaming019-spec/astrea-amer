<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** NTAG 424 DNA loyalty link (owner request 2026-12-23): one per business; the chip signs a new address on every tap. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ntag424_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->text('keys'); // encrypted: master, meta and file key (AES-128)
            $table->timestamps();
        });
        // One row per physical chip, made on its first valid tap. last_counter only ever goes up.
        Schema::create('ntag424_chips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->char('uid', 14);
            $table->unsignedInteger('last_counter');
            $table->timestamp('first_tap_at')->nullable();
            $table->timestamp('last_tap_at')->nullable();
            $table->unique(['business_id', 'uid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ntag424_chips');
        Schema::dropIfExists('ntag424_links');
    }
};
