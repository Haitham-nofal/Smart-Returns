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
    Schema::table('otps', function (Blueprint $table) {
        $table->foreignId('two_factor_challenge_id')->nullable()
            ->constrained('two_factor_challenges')
            ->cascadeOnDelete();
    });
}

public function down(): void
{
    Schema::table('otps', function (Blueprint $table) {
        $table->dropForeign(['two_factor_challenge_id']);
        $table->dropColumn('two_factor_challenge_id');
    });
}
};
