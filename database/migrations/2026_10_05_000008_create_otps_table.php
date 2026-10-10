<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('channel', ['sms', 'email']);
            $table->string('identifier');
            $table->string('code');
            $table->enum('action', [
                'change_email', 'change_phone', 'deactivate_account',
                'delete_account', 'login_2fa','forgot_password'
            ]);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['identifier', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otps');
    }
};
