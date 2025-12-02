<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->string('type'); // deposit, withdrawal, bet, payout, fee
            $table->decimal('amount', 20, 2);
            $table->decimal('balance_after', 20, 2)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('wallet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
