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
    Schema::create('revenue_allocations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
        $table->foreignId('course_id')->constrained()->cascadeOnDelete();
        $table->foreignId('instructor_id')->references('id')->on('users')->cascadeOnDelete();
        $table->decimal('gross_amount', 10, 2);      // المبلغ الكلي
        $table->decimal('platform_fee', 10, 2);      // حصة المنصة
        $table->decimal('instructor_amount', 10, 2); // حصة المدرب
        $table->string('status')->default('pending'); // pending, paid, refunded
        $table->string('idempotency_key')->unique();  // منع التكرار 🔑
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenue_allocations');
    }
};
