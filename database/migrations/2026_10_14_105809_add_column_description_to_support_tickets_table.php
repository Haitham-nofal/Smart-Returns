<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         if (! Schema::hasColumn('support_tickets', 'description')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }

            Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ticket_id')
                ->constrained('support_tickets')
                ->cascadeOnDelete();

            $table->string('file_name');
            $table->string('type', 20);
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size');

            $table->timestamps();

            $table->index('ticket_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_attachments');
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
