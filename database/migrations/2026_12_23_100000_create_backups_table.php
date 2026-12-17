<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16); // database | files
            $table->string('path')->nullable(); // relative to the protected backup folder
            $table->unsignedBigInteger('size')->nullable();
            $table->char('checksum', 64)->nullable(); // sha256
            $table->string('status', 16)->default('running'); // running | done | failed
            $table->string('error', 500)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete(); // null = scheduler
            $table->timestamp('restored_at')->nullable();
            $table->string('restored_by', 120)->nullable(); // restores run from the server console
            $table->index(['type', 'status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
