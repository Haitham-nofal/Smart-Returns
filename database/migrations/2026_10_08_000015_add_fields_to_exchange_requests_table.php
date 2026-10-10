<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_requests', function (Blueprint $table): void {
            $table->string('exchange_number')->nullable()->unique()->after('id');
            $table->unsignedBigInteger('buyer_id')->nullable()->after('order_id')->index();
            $table->string('original_product_name')->nullable()->after('original_variant_id');
            $table->string('requested_product_name')->nullable()->after('requested_variant_id');
            $table->text('buyer_notes')->nullable()->after('exchange_reason');
            $table->json('photos')->nullable()->after('buyer_notes');
        });
    }

    public function down(): void
    {
        Schema::table('exchange_requests', function (Blueprint $table): void {
            $table->dropColumn([
                'exchange_number',
                'buyer_id',
                'original_product_name',
                'requested_product_name',
                'buyer_notes',
                'photos',
            ]);
        });
    }
};
