<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\InstructorBalance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin',
            'email' => 'admin@career180.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // المدربين
        $instructors = [
            ['name' => 'أحمد محمد', 'email' => 'ahmed@career180.com'],
            ['name' => 'سارة علي', 'email' => 'sara@career180.com'],
            ['name' => 'محمود حسن', 'email' => 'mahmoud@career180.com'],
        ];

        foreach ($instructors as $instructor) {
            $user = User::create([
                'name' => $instructor['name'],
                'email' => $instructor['email'],
                'password' => Hash::make('password'),
                'role' => 'instructor',
            ]);

            // عمل balance لكل مدرب
            InstructorBalance::create([
                'user_id' => $user->id,
                'pending_balance' => 0,
                'paid_balance' => 0,
                'total_earned' => 0,
            ]);
        }

        // الطلاب
        $students = [
            ['name' => 'فاطمة أحمد', 'email' => 'fatma@student.com'],
            ['name' => 'علي حسين', 'email' => 'ali@student.com'],
            ['name' => 'نور محمد', 'email' => 'nour@student.com'],
        ];

        foreach ($students as $student) {
            User::create([
                'name' => $student['name'],
                'email' => $student['email'],
                'password' => Hash::make('password'),
                'role' => 'student',
            ]);
        }
    }
}