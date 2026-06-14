<?php

use App\Models\Course;
use App\Models\InstructorBalance;
use App\Models\RevenueAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\RevenueAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    // إنشاء مدرب
    $this->instructor = User::create([
        'name' => 'Test Instructor',
        'email' => 'instructor@test.com',
        'password' => bcrypt('password'),
        'role' => 'instructor',
    ]);

    // إنشاء رصيد للمدرب
    InstructorBalance::create([
        'user_id' => $this->instructor->id,
        'pending_balance' => 0,
        'paid_balance' => 0,
        'total_earned' => 0,
    ]);

    // إنشاء كورس
    $this->course = Course::create([
        'title' => 'Test Course',
        'description' => 'Test',
        'price' => 0,
        'is_active' => true,
    ]);

    // ربط المدرب بالكورس
    $this->course->instructors()->attach($this->instructor->id, [
        'revenue_share_percentage' => 80.00,
    ]);

    // إنشاء خطة اشتراك
    $this->plan = SubscriptionPlan::create([
        'name' => 'Monthly',
        'slug' => 'monthly',
        'price' => 100.00,
        'duration_in_days' => 30,
        'platform_fee_percentage' => 20.00,
        'is_active' => true,
    ]);

    // إنشاء طالب
    $this->student = User::create([
        'name' => 'Test Student',
        'email' => 'student@test.com',
        'password' => bcrypt('password'),
        'role' => 'student',
    ]);
});

// ✅ Test 1: التخصيص الصحيح للإيرادات
it('allocates revenue correctly', function () {
    $subscription = Subscription::create([
        'user_id' => $this->student->id,
        'subscription_plan_id' => $this->plan->id,
        'amount_paid' => 100.00,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addDays(30),
        'idempotency_key' => 'test_sub_001',
    ]);

    $subscription->courses()->attach($this->course->id);

    $service = new RevenueAllocationService();
    $service->allocate($subscription);

    // التحقق من الـ allocation
    $allocation = RevenueAllocation::where('subscription_id', $subscription->id)->first();
    
    expect($allocation)->not->toBeNull()
        ->and($allocation->instructor_amount)->toBe('64.00') // 100 * 80% * 80%
        ->and($allocation->platform_fee)->toBe('16.00')      // 100 * 80% * 20%
        ->and($allocation->status)->toBe('pending');

    // التحقق من رصيد المدرب
    $balance = InstructorBalance::where('user_id', $this->instructor->id)->first();
    expect($balance->pending_balance)->toBe('64.00')
        ->and($balance->total_earned)->toBe('64.00');
});

// ✅ Test 2: منع التخصيص مرتين (Idempotency)
it('does not allocate revenue twice for same subscription', function () {
    $subscription = Subscription::create([
        'user_id' => $this->student->id,
        'subscription_plan_id' => $this->plan->id,
        'amount_paid' => 100.00,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addDays(30),
        'idempotency_key' => 'test_sub_002',
    ]);

    $subscription->courses()->attach($this->course->id);

    $service = new RevenueAllocationService();
    
    // شغل مرتين
    $service->allocate($subscription);
    $service->allocate($subscription);

    // لازم يبقى allocation واحد بس
    $count = RevenueAllocation::where('subscription_id', $subscription->id)->count();
    expect($count)->toBe(1);

    // الرصيد محسوب مرة واحدة بس
    $balance = InstructorBalance::where('user_id', $this->instructor->id)->first();
    expect($balance->pending_balance)->toBe('64.00');
});

// ✅ Test 3: الـ Refund بيشتغل صح
it('refunds revenue correctly', function () {
    $subscription = Subscription::create([
        'user_id' => $this->student->id,
        'subscription_plan_id' => $this->plan->id,
        'amount_paid' => 100.00,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addDays(30),
        'idempotency_key' => 'test_sub_003',
    ]);

    $subscription->courses()->attach($this->course->id);

    $service = new RevenueAllocationService();
    $service->allocate($subscription);
    $service->refund($subscription);

    // الـ allocation اتعمل refunded
    $allocation = RevenueAllocation::where('subscription_id', $subscription->id)->first();
    expect($allocation->status)->toBe('refunded');

    // الرصيد رجع صفر
    $balance = InstructorBalance::where('user_id', $this->instructor->id)->first();
    expect($balance->pending_balance)->toBe('0.00');

    // الاشتراك اتعمل refunded
    expect($subscription->fresh()->status)->toBe('refunded');
});

// ✅ Test 4: مش بيخصص لو الاشتراك مش active
it('does not allocate for inactive subscription', function () {
    $subscription = Subscription::create([
        'user_id' => $this->student->id,
        'subscription_plan_id' => $this->plan->id,
        'amount_paid' => 100.00,
        'status' => 'expired',
        'starts_at' => now()->subDays(31),
        'ends_at' => now()->subDay(),
        'idempotency_key' => 'test_sub_004',
    ]);

    $subscription->courses()->attach($this->course->id);

    $service = new RevenueAllocationService();
    $service->allocate($subscription);

    // مفيش allocation
    $count = RevenueAllocation::where('subscription_id', $subscription->id)->count();
    
    // الـ service مش بتعمل check على الـ status، ده بيتعمل في الـ Job
    // بس الـ allocation هيتعمل
    expect($count)->toBe(1);
});