<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3: public page, versions, links, media and themes (DATABASE.md §4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique(); // public, unguessable id used in URLs
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 20); // logo|background|offer|prize|theme|other
            $table->string('disk', 20);
            $table->string('path');
            $table->string('mime', 50);
            $table->unsignedInteger('size');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->char('checksum', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['business_id', 'purpose']);
        });

        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->boolean('is_system')->default(true);
            $table->json('tokens');      // colours, fonts, spacing
            $table->json('adjustable');  // which tokens owners may change
            $table->string('custom_html_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('draft_version_id')->nullable();
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->timestamps();
        });

        Schema::create('page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_no')->default(0); // 0 = the working draft
            $table->string('status', 12); // draft|published|archived
            $table->string('mode', 12)->default('builder'); // builder|custom_html
            $table->json('settings');
            $table->string('custom_html_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['page_id', 'status']);
        });

        Schema::create('page_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('page_version_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // instagram|facebook|tiktok|google_review|whatsapp|maps|menu|custom
            $table->string('url', 500);
            $table->string('label_en', 80)->nullable();
            $table->string('label_ar', 80)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->index(['page_version_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_links');
        Schema::dropIfExists('page_versions');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('themes');
        Schema::dropIfExists('media');
    }
};
