<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('policy_id')->constrained('return_policies')->restrictOnDelete();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('buyer_id');
            $table->string('rma_no')->nullable()->unique();
            $table->enum('status', [
                'pending', 'approved', 'in_transit', 'received',
                'refunded', 'rejected', 'cancelled',
            ])->default('pending');
            $table->string('reason_code');
            $table->text('reason_text')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('buyer_notes')->nullable();
            $table->json('evidence');
            $table->timestamp('sla_due_at')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
    }
};
