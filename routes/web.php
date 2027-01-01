<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\Auth\AdminAuthenticatedSessionController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\EmployeeSearchController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\MoreController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkLocationController;
use App\Http\Controllers\WorkSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');

Route::get('/about', [LegalPageController::class, 'show'])
    ->defaults('page', 'about')
    ->name('legal.about');
Route::get('/terms', [LegalPageController::class, 'show'])
    ->defaults('page', 'terms')
    ->name('legal.terms');
Route::get('/privacy', [LegalPageController::class, 'show'])
    ->defaults('page', 'privacy')
    ->name('legal.privacy');
Route::get('/cookies', [LegalPageController::class, 'show'])
    ->defaults('page', 'cookies')
    ->name('legal.cookies');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::post('/admin/login', [AdminAuthenticatedSessionController::class, 'store'])->name('admin.login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('password.email');

Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('/work/arrive', [WorkSessionController::class, 'store'])->name('work.store');
    Route::patch('/work/sessions/{workSession}/activity', [WorkSessionController::class, 'updateActivity'])->name('work.activity');
    Route::post('/work/location/check', [WorkLocationController::class, 'check'])->name('work.location.check');
    Route::post('/work/location/address', [WorkLocationController::class, 'checkAddress'])->name('work.location.address');
    Route::get('/employees/search', EmployeeSearchController::class)->name('employees.search');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');

    Route::get('/absences', [AbsenceController::class, 'index'])->name('absences.index');
    Route::get('/absences/create/{type}', [AbsenceController::class, 'create'])->name('absences.create');
    Route::post('/absences', [AbsenceController::class, 'store'])->name('absences.store');
    Route::get('/absences/{absence}/certificate', [AbsenceController::class, 'certificate'])->name('absences.certificate');

    Route::get('/report', [MonthlyReportController::class, 'index'])->name('report.index');
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');

    Route::get('/more', [MoreController::class, 'index'])->name('more.index');
    Route::get('/more/pin', [MoreController::class, 'pin'])->name('more.pin');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});
