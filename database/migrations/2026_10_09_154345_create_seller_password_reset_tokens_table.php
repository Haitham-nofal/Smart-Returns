```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_password_reset_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('seller_user_id')
                ->constrained('seller_users')
                ->cascadeOnDelete();

            $table->string('token_hash')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['seller_user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_password_reset_tokens');
    }
};

