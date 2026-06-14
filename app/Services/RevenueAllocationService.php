<?php

namespace App\Services;

use App\Models\Course;
use App\Models\InstructorBalance;
use App\Models\RevenueAllocation;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RevenueAllocationService
{
    public function allocate(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $plan = $subscription->plan;
            $courses = $subscription->courses;

            if ($courses->isEmpty()) {
                return;
            }

            // تقسيم المبلغ بالتساوي على الكورسات
            $amountPerCourse = $subscription->amount_paid / $courses->count();

            foreach ($courses as $course) {
                foreach ($course->instructors as $instructor) {
                    // حساب الحصص
                    $revenueShare = $instructor->pivot->revenue_share_percentage / 100;
                    $platformFeePercent = $plan->platform_fee_percentage / 100;

                    $grossAmount = $amountPerCourse * $revenueShare;
                    $platformFee = $grossAmount * $platformFeePercent;
                    $instructorAmount = $grossAmount - $platformFee;

                    // idempotency key منع التكرار
                    $idempotencyKey = "allocation_{$subscription->id}_{$course->id}_{$instructor->id}";

                    // لو موجودة قبل كده، متعملهاش تاني
                    $existing = RevenueAllocation::where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        continue;
                    }

                    // إنشاء الـ allocation
                    RevenueAllocation::create([
                        'subscription_id' => $subscription->id,
                        'course_id' => $course->id,
                        'instructor_id' => $instructor->id,
                        'gross_amount' => $grossAmount,
                        'platform_fee' => $platformFee,
                        'instructor_amount' => $instructorAmount,
                        'status' => 'pending',
                        'idempotency_key' => $idempotencyKey,
                    ]);

                    // تحديث رصيد المدرب
                    InstructorBalance::where('user_id', $instructor->id)
                        ->lockForUpdate()
                        ->first()
                        ->increment('pending_balance', $instructorAmount);

                    InstructorBalance::where('user_id', $instructor->id)
                        ->increment('total_earned', $instructorAmount);
                }
            }
        });
    }

    public function refund(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $allocations = RevenueAllocation::where('subscription_id', $subscription->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();

            foreach ($allocations as $allocation) {
                $allocation->update(['status' => 'refunded']);

                // خصم من رصيد المدرب
                InstructorBalance::where('user_id', $allocation->instructor_id)
                    ->decrement('pending_balance', $allocation->instructor_amount);

                InstructorBalance::where('user_id', $allocation->instructor_id)
                    ->decrement('total_earned', $allocation->instructor_amount);
            }

            $subscription->update([
                'status' => 'refunded',
                'refunded_at' => now(),
            ]);
        });
    }
}