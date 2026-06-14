<?php

namespace App\Contracts;

interface PaymentProviderInterface
{
    public function pay(string $idempotencyKey, float $amount, array $metadata = []): array;
}