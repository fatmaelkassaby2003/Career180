<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayoutTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payout_batch_id', 'external_transaction_id',
        'status', 'response_payload', 'attempted_at'
    ];

    protected $casts = [
        'attempted_at' => 'datetime',
    ];

    public function payoutBatch()
    {
        return $this->belongsTo(PayoutBatch::class);
    }
}