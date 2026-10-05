<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_events', function (Blueprint $table): void {
            $table->id();
            $table->enum('entity_type', ['return_request', 'refund', 'exchange_request']);
            $table->unsignedBigInteger('entity_id');
            $table->string('from_status');
            $table->string('to_status');
            $table->enum('actor_type', ['seller_user', 'marketplace_admin', 'system']);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_events');
    }
};
