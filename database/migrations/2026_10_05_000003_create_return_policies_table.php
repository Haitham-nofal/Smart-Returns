<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->unsignedInteger('return_days');
            $table->unsignedInteger('refund_days');
            $table->json('conditions');
            $table->enum('shipping_payer_rule', ['seller', 'buyer', 'reason_dependent']);
            $table->boolean('exchange_allowed')->default(false);
            $table->text('policy_text_ar');
            $table->text('policy_text_en');
            $table->timestamp('effective_from');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['seller_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_policies');
    }
};
