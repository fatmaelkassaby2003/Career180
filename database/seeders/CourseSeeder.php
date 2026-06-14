<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $instructors = User::where('role', 'instructor')->get();

        $courses = [
            [
                'title' => 'Laravel من الصفر للاحتراف',
                'description' => 'تعلم Laravel 11 بشكل كامل',
                'price' => 0,
                'is_active' => true,
            ],
            [
                'title' => 'Vue.js والتطبيقات التفاعلية',
                'description' => 'بناء تطبيقات Frontend احترافية',
                'price' => 0,
                'is_active' => true,
            ],
            [
                'title' => 'قواعد البيانات المتقدمة',
                'description' => 'MySQL وتحسين الأداء',
                'price' => 0,
                'is_active' => true,
            ],
        ];

        foreach ($courses as $index => $courseData) {
            $course = Course::create($courseData);

            // كل كورس ليه مدرب
            $instructor = $instructors[$index % $instructors->count()];
            $course->instructors()->attach($instructor->id, [
                'revenue_share_percentage' => 80.00,
            ]);
        }
    }
}