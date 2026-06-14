<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description', 'price', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function instructors()
    {
        return $this->belongsToMany(User::class, 'course_instructors')
                    ->withPivot('revenue_share_percentage')
                    ->withTimestamps();
    }

    public function subscriptions()
    {
        return $this->belongsToMany(Subscription::class, 'subscription_course')
                    ->withTimestamps();
    }

    public function revenueAllocations()
    {
        return $this->hasMany(RevenueAllocation::class);
    }
}