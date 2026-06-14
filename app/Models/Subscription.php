<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'subscription_plan_id', 'amount_paid',
        'status', 'starts_at', 'ends_at', 
        'refunded_at', 'idempotency_key'
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'refunded_at' => 'datetime',
        'amount_paid' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'subscription_course')
                    ->withTimestamps();
    }

    public function revenueAllocations()
    {
        return $this->hasMany(RevenueAllocation::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}