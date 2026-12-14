<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/session/status', [\App\Http\Controllers\SessionController::class,'status'])->name('session.status');
Route::get('/session/changed', [\App\Http\Controllers\SessionController::class,'changed'])->name('session.changed');

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/find-drivers', [PublicController::class, 'drivers'])->name('drivers.index');
Route::post('/find-drivers/service', [PublicController::class, 'searchService'])->middleware('throttle:30,1')->name('drivers.service');
Route::get('/drivers/{driver}', [PublicController::class, 'show'])->name('drivers.show');
Route::get('/drivers/{driver}/photo', [PublicController::class, 'photo'])->withoutMiddleware([\Illuminate\Session\Middleware\StartSession::class,\Illuminate\View\Middleware\ShareErrorsFromSession::class,\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('drivers.photo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'choose'])->name('register');
    Route::get('/register/{role}', [RegisteredUserController::class, 'create'])->whereIn('role', ['student', 'driver'])->name('register.role');
    Route::post('/register/{role}', [RegisteredUserController::class, 'store'])->whereIn('role', ['student', 'driver'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/activity/chat', [ActivityController::class, 'chat'])->name('activity.chat');
    Route::get('/activity/badges', [ActivityController::class, 'badges'])->name('activity.badges');
    Route::get('/activity/notifications', [ActivityController::class, 'notifications'])->name('activity.notifications');
    Route::post('/activity/notifications/read', [ActivityController::class, 'markNotificationsRead'])->name('activity.notifications.read');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/student', [DashboardController::class, 'student'])->middleware('role:student')->name('student.dashboard');
    Route::get('/student/find-drivers', [PublicController::class, 'drivers'])->middleware('role:student')->name('student.drivers.index');
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/driver/{driver}', [StudentController::class, 'driver'])->name('driver.show');
        Route::get('/subscribe/{driver}', [StudentController::class, 'subscribe'])->name('subscribe');
        Route::post('/subscribe/{driver}', [StudentController::class, 'sendRequest'])->name('subscribe.store');
        Route::post('/payments/{payment}/receipt', [StudentController::class, 'uploadReceipt'])->name('payments.receipt');
        Route::post('/payments/{payment}/cash', [StudentController::class, 'claimCashPayment'])->name('payments.cash');
        Route::post('/reviews/{subscription}', [StudentController::class, 'storeReview'])->name('reviews.store');
        Route::get('/{page}', [StudentController::class, 'page'])->whereIn('page', ['subscription', 'schedule', 'payments', 'messages', 'notifications', 'history', 'reviews', 'profile', 'emergency'])->name('page');
        Route::put('/profile', [StudentController::class, 'updateProfile'])->name('profile.update');
        Route::post('/messages', [StudentController::class, 'sendMessage'])->name('messages.store');
    });
    Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(function () {
        Route::get('/', [DriverController::class, 'dashboard'])->name('dashboard');
        Route::get('/{page}', [DriverController::class, 'page'])->whereIn('page', ['profile','vehicle','verification','availability','schedule','requests','active','payments','messages','notifications','ratings','history','emergency'])->name('page');
        Route::put('/profile/update', [DriverController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/photo', [DriverController::class, 'updateProfilePhoto'])->name('profile.photo.update');
        Route::post('/profile/id-document', [DriverController::class, 'uploadVehicleDocument'])->defaults('document', 'id')->name('profile.document.upload');
        Route::get('/profile/id-document', [DriverController::class, 'vehicleFile'])->defaults('file', 'id')->name('profile.document.show');
        Route::put('/vehicle/update', [DriverController::class, 'updateVehicle'])->name('vehicle.update');
        Route::post('/vehicle/document/{document}', [DriverController::class, 'uploadVehicleDocument'])->whereIn('document', ['registration', 'license'])->name('vehicle.document.upload');
        Route::get('/vehicle/file/{file}', [DriverController::class, 'vehicleFile'])->whereIn('file', ['photo', 'registration', 'license'])->name('vehicle.file');
        Route::put('/availability/update', [DriverController::class, 'updateAvailability'])->name('availability.update');
        Route::post('/requests/{subscription}', [DriverController::class, 'decideSubscription'])->name('requests.decide');
        Route::post('/payments/{payment}', [DriverController::class, 'decidePayment'])->name('payments.decide');
        Route::get('/payments/{payment}/receipt', [DriverController::class, 'paymentReceipt'])->name('payments.receipt');
        Route::post('/messages/send', [DriverController::class, 'sendMessage'])->name('messages.store');
        Route::post('/emergency/report', [DriverController::class, 'emergency'])->name('emergency.store');
        Route::post('/emergency/{report}/respond', [\App\Http\Controllers\EmergencyController::class, 'respond'])->name('emergency.respond');
        Route::post('/emergency/{report}/cancel', [\App\Http\Controllers\EmergencyController::class, 'cancel'])->name('emergency.cancel');
    });
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/{page}', [AdminController::class, 'page'])->whereIn('page', ['students','drivers','verification','subscriptions','ratings','emergency','reports'])->name('page');
        Route::get('/verification/{driver}', [AdminController::class, 'review'])->name('verification.review');
        Route::get('/verification/{driver}/document/{document}', [AdminController::class, 'verificationDocument'])->whereIn('document', ['id', 'license', 'registration'])->name('verification.document');
        Route::post('/verification/{driver}', [AdminController::class, 'decideVerification'])->name('verification.decide');
        Route::post('/emergency/{report}/assign', [AdminController::class, 'assignBackup'])->name('emergency.assign');
        Route::post('/emergency/{report}/search', [\App\Http\Controllers\EmergencyController::class, 'search'])->name('emergency.search');
        Route::post('/emergency/{report}/settle', [\App\Http\Controllers\EmergencyController::class, 'settle'])->name('emergency.settle');
    });
    Route::redirect('/student/dashboard', '/student');
    Route::redirect('/driver/dashboard', '/driver');
    Route::redirect('/admin/dashboard', '/admin');
});
