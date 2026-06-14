<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstructorBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'pending_balance', 
        'paid_balance', 'total_earned'
    ];

    protected $casts = [
        'pending_balance' => 'decimal:2',
        'paid_balance' => 'decimal:2',
        'total_earned' => 'decimal:2',
    ];

    public function instructor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}