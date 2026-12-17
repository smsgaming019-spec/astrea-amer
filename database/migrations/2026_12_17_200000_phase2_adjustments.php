<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Draft invoices get their number only when issued (sequential, no gaps from drafts).
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('number', 40)->nullable()->change();
            $table->timestamp('issued_at')->nullable()->after('status');
            $table->timestamp('voided_at')->nullable()->after('paid_at');
            $table->string('void_reason')->nullable()->after('voided_at');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('status');
            $table->string('cancel_reason')->nullable()->after('cancelled_at');
            $table->foreignId('activation_request_id')->nullable()->after('price_id')->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->index(['business_id', 'bundle_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'bundle_id', 'status']);
            $table->dropConstrainedForeignId('activation_request_id');
            $table->dropColumn(['cancelled_at', 'cancel_reason', 'notes']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['issued_at', 'voided_at', 'void_reason']);
            $table->string('number', 40)->nullable(false)->change();
        });
    }
};
