<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_id')->nullable()->unique()->constrained('return_requests')->nullOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('order_id');
            $table->decimal('original_amount', 12, 2);
            $table->decimal('refund_amount', 12, 2);
            $table->enum('method', ['card', 'wallet', 'bank_transfer', 'store_credit']);
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->text('failure_reason')->nullable();
            $table->unsignedInteger('retries_count')->default(0);
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
