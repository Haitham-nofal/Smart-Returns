<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_id')->constrained('return_requests')->cascadeOnDelete();
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('product_image_url')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->enum('inspection_result', ['accepted', 'accepted_with_deduction', 'rejected'])->nullable();
            $table->boolean('restock_flag')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
    }
};
