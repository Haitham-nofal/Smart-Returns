<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('original_variant_id');
            $table->unsignedBigInteger('requested_variant_id');
            $table->decimal('price_diff', 12, 2);
            $table->enum('stock_status', ['in_stock', 'out_of_stock']);
            $table->enum('shipping_status', ['pickup_pending', 'in_transit', 'delivered']);
            $table->enum('status', ['pending', 'approved', 'completed', 'rejected'])->default('pending');
            $table->string('exchange_reason');
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_requests');
    }
};
