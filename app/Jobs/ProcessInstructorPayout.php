<?php

namespace App\Jobs;

use App\Contracts\PaymentProviderInterface;
use App\Models\InstructorBalance;
use App\Models\PayoutBatch;
use App\Models\PayoutTransaction;
use App\Models\RevenueAllocation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessInstructorPayout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $backoff = 120;

    public function __construct(
        public readonly PayoutBatch $payoutBatch
    ) {}

    public function handle(PaymentProviderInterface $paymentProvider): void
    {
        Log::info("Processing payout for batch #{$this->payoutBatch->id}");

        // لو اتدفعت قبل كده، متعملهاش تاني ✅
        if ($this->payoutBatch->status === 'completed') {
            Log::warning("Payout batch #{$this->payoutBatch->id} already completed, skipping.");
            return;
        }

        // لو شغالة دلوقتي، متعملهاش تاني ✅
        if ($this->payoutBatch->status === 'processing') {
            Log::warning("Payout batch #{$this->payoutBatch->id} already processing, skipping.");
            return;
        }

        DB::transaction(function () use ($paymentProvider) {
            // Lock عشان منع Race Condition ✅
            $batch = PayoutBatch::where('id', $this->payoutBatch->id)
                ->lockForUpdate()
                ->first();

            if (in_array($batch->status, ['completed', 'processing'])) {
                return;
            }

            // تغيير الحالة لـ processing
            $batch->update(['status' => 'processing']);

            // محاولة الدفع
            $response = $paymentProvider->pay(
                idempotencyKey: $batch->idempotency_key,
                amount: $batch->amount,
                metadata: [
                    'instructor_id' => $batch->instructor_id,
                    'batch_id' => $batch->id,
                ]
            );

            // تسجيل المحاولة
            PayoutTransaction::create([
                'payout_batch_id' => $batch->id,
                'external_transaction_id' => $response['transaction_id'] ?? null,
                'status' => $response['status'],
                'response_payload' => json_encode($response),
                'attempted_at' => now(),
            ]);

            if ($response['status'] === 'success') {
                // تحديث الـ batch
                $batch->update([
                    'status' => 'completed',
                    'processed_at' => now(),
                ]);

                // تحديث الـ allocations
                RevenueAllocation::where('instructor_id', $batch->instructor_id)
                    ->where('status', 'pending')
                    ->update(['status' => 'paid']);

                // تحديث رصيد المدرب
                InstructorBalance::where('user_id', $batch->instructor_id)
                    ->lockForUpdate()
                    ->first()
                    ->tap(function ($balance) use ($batch) {
                        $balance->decrement('pending_balance', $batch->amount);
                        $balance->increment('paid_balance', $batch->amount);
                    });

                Log::info("Payout completed for batch #{$batch->id}");

                        } elseif ($response['status'] === 'timeout') {
                // Timeout - هنحاول تاني
                $batch->update(['status' => 'pending']);
                
                // سجل المحاولة
                PayoutTransaction::create([
                    'payout_batch_id' => $batch->id,
                    'external_transaction_id' => null,
                    'status' => 'timeout',
                    'response_payload' => json_encode($response),
                    'attempted_at' => now(),
                ]);
                
                throw new \RuntimeException("Payment gateway timeout for batch #{$batch->id}");
            } else {
                // فشل دائم
                $batch->update(['status' => 'failed']);
                Log::error("Payout failed for batch #{$batch->id}: " . ($response['error'] ?? 'unknown'));
            }
        });
    }

        public function failed(\Throwable $exception): void
    {
        Log::error("Payout job failed for batch #{$this->payoutBatch->id}: {$exception->getMessage()}");

        // لو كان timeout، متغيرش الحالة عشان يحاول تاني
        if (str_contains($exception->getMessage(), 'timeout')) {
            return;
        }

        $this->payoutBatch->update(['status' => 'failed']);
    }
}