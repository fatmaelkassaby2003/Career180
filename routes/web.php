<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\InstructorDashboard;

Route::get('/instructor/{instructorId}/dashboard', InstructorDashboard::class);
Route::get('/', function () {
    return view('welcome');
});
