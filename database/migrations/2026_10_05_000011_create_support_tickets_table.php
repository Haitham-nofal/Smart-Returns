<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('seller_users')->restrictOnDelete();
            $table->foreignId('return_id')->nullable()->constrained('return_requests')->nullOnDelete();
            $table->enum('category', ['orders', 'returns', 'refunds', 'account']);
            $table->string('subject');
            $table->enum('status', ['open', 'in_progress', 'awaiting_seller', 'resolved', 'closed'])->default('open');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};

