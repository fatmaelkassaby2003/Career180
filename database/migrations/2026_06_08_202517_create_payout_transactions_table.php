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
    Schema::create('payout_transactions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('payout_batch_id')->constrained()->cascadeOnDelete();
        $table->string('external_transaction_id')->nullable(); // من مزود الدفع
        $table->string('status'); // pending, success, failed, timeout
        $table->text('response_payload')->nullable(); // رد مزود الدفع
        $table->timestamp('attempted_at')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payout_transactions');
    }
};
