<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('admin.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

//use Auth Middleware for admin routes
Route::middleware(['auth'])->group(function () {
    // Route::get('/admin/dashboard', [AdminController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::get('/admin/profile', [AdminController::class, 'adminProfile'])->name('admin.profile');
    //admin.profile.update
    Route::post('/admin/profile/update', [AdminController::class, 'adminProfileUpdate'])->name('admin.profile.update');
    //admin.change.password
    Route::post('/admin/change/password', [AdminController::class, 'adminChangePassword'])->name('admin.change.password');
});

Route::get('/admin/logout', [AdminController::class, 'adminLogout'])->name('admin.logout');

Route::post('/admin/login', [AdminController::class, 'adminLogin'])->name('admin.login');

Route::get('/admin/login/verification', [AdminController::class, 'showVerificationForm'])->name('custom.verify.form');
//admin.login.verify
Route::post('/admin/login/verification', [AdminController::class, 'verifyLogin'])->name('admin.login.verify');

require __DIR__.'/auth.php';
