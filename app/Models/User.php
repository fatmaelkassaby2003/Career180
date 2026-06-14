<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', // student, instructor
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // العلاقات
    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_instructors')
                    ->withPivot('revenue_share_percentage')
                    ->withTimestamps();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function instructorBalance()
    {
        return $this->hasOne(InstructorBalance::class);
    }

    public function revenueAllocations()
    {
        return $this->hasMany(RevenueAllocation::class, 'instructor_id');
    }

    public function payoutBatches()
    {
        return $this->hasMany(PayoutBatch::class, 'instructor_id');
    }

    public function isInstructor(): bool
    {
        return $this->role === 'instructor';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }
}