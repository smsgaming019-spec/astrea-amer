<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Owner request 2026-12-23: the business owner writes a notification, chooses its look and time, and it reaches consenting loyalty customers. */
return new class extends Migration
{
    public function up(): void
    {
        // One phone (browser) of one customer that said yes. Deleted when they turn it off or the phone is gone.
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_customer_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key', 100);
            $table->string('auth_secret', 40);
            $table->timestamps();
            $table->index(['business_id', 'loyalty_customer_id']);
        });

        Schema::create('push_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 60);
            $table->string('body', 200);
            $table->json('look'); // background, text, accent, font, picture
            $table->uuid('image')->nullable(); // media uuid
            $table->string('audience', 12)->default('all'); // all|regular|near
            $table->string('status', 10)->default('scheduled'); // scheduled|sending|sent|cancelled|missed
            $table->dateTime('send_at');
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'send_at']);
            $table->index(['business_id', 'send_at']);
        });

        Schema::create('push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('push_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('push_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->char('token', 32)->unique();
            $table->string('status', 8)->default('pending'); // pending|sent|gone|failed
            $table->dateTime('opened_at')->nullable();
            $table->dateTime('created_at');
            $table->unique(['push_message_id', 'push_subscription_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['push_deliveries', 'push_messages', 'push_subscriptions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
