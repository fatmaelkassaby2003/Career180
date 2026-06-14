<?php

use App\Contracts\PaymentProviderInterface;
use App\Jobs\ProcessInstructorPayout;
use App\Models\InstructorBalance;
use App\Models\PayoutBatch;
use App\Models\PayoutTransaction;
use App\Models\RevenueAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->instructor = User::create([
        'name' => 'Test Instructor',
        'email' => 'instructor@test.com',
        'password' => bcrypt('password'),
        'role' => 'instructor',
    ]);

    InstructorBalance::create([
        'user_id' => $this->instructor->id,
        'pending_balance' => 100.00,
        'paid_balance' => 0,
        'total_earned' => 100.00,
    ]);
});

// ✅ Test 1: الدفع الناجح
it('processes successful payout', function () {
    // Mock مزود الدفع عشان يرجع نجاح
    $mockProvider = Mockery::mock(PaymentProviderInterface::class);
    $mockProvider->shouldReceive('pay')->once()->andReturn([
        'status' => 'success',
        'transaction_id' => 'TXN-TEST-001',
        'amount' => 100.00,
        'idempotency_key' => 'test_key',
        'timestamp' => now()->toISOString(),
    ]);
    app()->instance(PaymentProviderInterface::class, $mockProvider);

    $batch = PayoutBatch::create([
        'instructor_id' => $this->instructor->id,
        'amount' => 100.00,
        'status' => 'pending',
        'idempotency_key' => 'payout_test_001',
    ]);

    ProcessInstructorPayout::dispatchSync($batch);

    // التحقق
    expect($batch->fresh()->status)->toBe('completed');
    
    $balance = InstructorBalance::where('user_id', $this->instructor->id)->first();
    expect($balance->pending_balance)->toBe('0.00')
        ->and($balance->paid_balance)->toBe('100.00');

    $transaction = PayoutTransaction::where('payout_batch_id', $batch->id)->first();
    expect($transaction->status)->toBe('success');
});

// ✅ Test 2: منع الدفع مرتين (Idempotency)
it('does not process completed payout twice', function () {
    $mockProvider = Mockery::mock(PaymentProviderInterface::class);
    // مش المفروض يتكلم مزود الدفع خالص
    $mockProvider->shouldNotReceive('pay');
    app()->instance(PaymentProviderInterface::class, $mockProvider);

    $batch = PayoutBatch::create([
        'instructor_id' => $this->instructor->id,
        'amount' => 100.00,
        'status' => 'completed', // خلاص اتدفعت
        'idempotency_key' => 'payout_test_002',
        'processed_at' => now(),
    ]);

    ProcessInstructorPayout::dispatchSync($batch);

    // الحالة فضلت completed
    expect($batch->fresh()->status)->toBe('completed');
    
    // مفيش transaction جديدة
    expect(PayoutTransaction::where('payout_batch_id', $batch->id)->count())->toBe(0);
});

// ✅ Test 3: معالجة الـ Timeout
it('handles payment timeout and retries', function () {
    $mockProvider = Mockery::mock(PaymentProviderInterface::class);
    $mockProvider->shouldReceive('pay')->once()->andReturn([
        'status' => 'timeout',
        'error' => 'gateway_timeout',
        'idempotency_key' => 'test_key',
        'timestamp' => now()->toISOString(),
    ]);
    app()->instance(PaymentProviderInterface::class, $mockProvider);

    $batch = PayoutBatch::create([
        'instructor_id' => $this->instructor->id,
        'amount' => 100.00,
        'status' => 'pending',
        'idempotency_key' => 'payout_test_003',
    ]);

    // المفروض يرمي exception عشان يعيد المحاولة
    expect(fn() => ProcessInstructorPayout::dispatchSync($batch))
        ->toThrow(\RuntimeException::class);

    // الحالة رجعت pending عشان يحاول تاني
    expect($batch->fresh()->status)->toBe('pending');
});

// ✅ Test 4: معالجة الفشل الدائم
it('handles permanent payment failure', function () {
    $mockProvider = Mockery::mock(PaymentProviderInterface::class);
    $mockProvider->shouldReceive('pay')->once()->andReturn([
        'status' => 'failed',
        'error' => 'insufficient_funds',
        'idempotency_key' => 'test_key',
        'timestamp' => now()->toISOString(),
    ]);
    app()->instance(PaymentProviderInterface::class, $mockProvider);

    $batch = PayoutBatch::create([
        'instructor_id' => $this->instructor->id,
        'amount' => 100.00,
        'status' => 'pending',
        'idempotency_key' => 'payout_test_004',
    ]);

    ProcessInstructorPayout::dispatchSync($batch);

    expect($batch->fresh()->status)->toBe('failed');
    
    $transaction = PayoutTransaction::where('payout_batch_id', $batch->id)->first();
    expect($transaction->status)->toBe('failed');
});

// ✅ Test 5: منع Race Condition
    it('prevents race condition with lock', function () {
    $batch = PayoutBatch::create([
        'instructor_id' => $this->instructor->id,
        'amount' => 100.00,
        'status' => 'processing',
        'idempotency_key' => 'payout_test_005',
    ]);

    ProcessInstructorPayout::dispatchSync($batch);

    // الحالة فضلت processing
    expect($batch->fresh()->status)->toBe('processing');
    
    // مفيش transaction
    expect(PayoutTransaction::where('payout_batch_id', $batch->id)->count())->toBe(0);
});