<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Links Manager: an optional short line under each link name (English and Arabic). Reversible. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_links', function (Blueprint $table) {
            $table->string('note_en', 80)->nullable()->after('label_ar');
            $table->string('note_ar', 80)->nullable()->after('note_en');
        });
    }

    public function down(): void
    {
        Schema::table('page_links', fn (Blueprint $table) => $table->dropColumn(['note_en', 'note_ar']));
    }
};
