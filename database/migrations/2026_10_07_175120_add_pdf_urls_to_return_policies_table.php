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
        Schema::table('return_policies', function (Blueprint $table) {
            //
            $table->string('return_policy_file_url')->nullable();
            $table->string('return_period_file_url')->nullable();
            $table->string('conditions_file_url')->nullable();
            $table->string('shipping_policy_file_url')->nullable();
            $table->string('refund_policy_file_url')->nullable();
            $table->string('exchange_policy_file_url')->nullable();
            $table->string('who_pays_return_shipping')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('return_policies', function (Blueprint $table) {
            //
        });
    }
};
