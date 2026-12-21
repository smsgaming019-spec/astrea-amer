<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Links Manager: an optional icon per link (null = the link type's own icon, "none" = no icon). Reversible. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_links', function (Blueprint $table) {
            $table->string('icon', 20)->nullable()->after('label_ar');
        });
    }

    public function down(): void
    {
        Schema::table('page_links', fn (Blueprint $table) => $table->dropColumn('icon'));
    }
};
