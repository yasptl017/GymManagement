<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GymController as AdminGymController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Gym\BranchController;
use App\Http\Controllers\Gym\CurrentBranchController;
use App\Http\Controllers\Gym\DashboardController as GymDashboardController;
use App\Http\Controllers\Gym\EnquiryController;
use App\Http\Controllers\Gym\MemberController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', HomeController::class)->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/gyms', [AdminGymController::class, 'index'])->name('gyms.index');
    });

    Route::prefix('gym')->name('gym.')->middleware('role:gym_owner')->group(function () {
        Route::get('/', GymDashboardController::class)->name('dashboard');
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/create', [EnquiryController::class, 'create'])->name('enquiries.create');
        Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::put('/current-branch', [CurrentBranchController::class, 'update'])->name('current-branch.update');
    });
});
