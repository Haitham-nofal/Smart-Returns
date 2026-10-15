
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
            $table->dropUnique(['ticket_id']);
        });

        Schema::table('chats', function (Blueprint $table) {
            $table->foreign('ticket_id')
                ->references('id')
                ->on('support_tickets')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
        });

        Schema::table('chats', function (Blueprint $table) {
            $table->foreign('ticket_id')
                ->references('id')
                ->on('return_requests')
                ->cascadeOnDelete();
        });
    }
};