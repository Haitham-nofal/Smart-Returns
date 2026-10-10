<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->string('idempotency_key', 100)->nullable()->unique()->after('order_id');
            $table->string('gateway_reference', 100)->nullable()->after('idempotency_key');
            $table->string('reason')->nullable()->after('status');
            $table->enum('status', ['pending', 'completed', 'failed', 'escalated'])->default('pending')->change();
            $table->index(['seller_id', 'method']);
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropIndex(['seller_id', 'method']);
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'gateway_reference', 'reason']);
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending')->change();
        });
    }
};
