<?php

namespace App\Services;

use App\Contracts\PaymentProviderInterface;
use Illuminate\Support\Str;

class MockPaymentProvider implements PaymentProviderInterface
{
    public function pay(string $idempotencyKey, float $amount, array $metadata = []): array
    {
        // محاكاة تأخير الشبكة
        usleep(rand(100000, 500000));

        $random = rand(1, 10);

        // 60% نجاح
        if ($random <= 6) {
            return [
                'status' => 'success',
                'transaction_id' => 'TXN-' . Str::upper(Str::random(10)),
                'amount' => $amount,
                'idempotency_key' => $idempotencyKey,
                'timestamp' => now()->toISOString(),
            ];
        }

        // 20% فشل دائم
        if ($random <= 8) {
            return [
                'status' => 'failed',
                'error' => 'insufficient_funds',
                'idempotency_key' => $idempotencyKey,
                'timestamp' => now()->toISOString(),
            ];
        }

        // 20% timeout
        return [
            'status' => 'timeout',
            'error' => 'gateway_timeout',
            'idempotency_key' => $idempotencyKey,
            'timestamp' => now()->toISOString(),
        ];
    }
}