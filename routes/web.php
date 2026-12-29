<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Modules\Booking\Http\Controllers\AvailabilityRuleController;
use App\Modules\Booking\Http\Controllers\BookingLinkController;
use App\Modules\Booking\Http\Controllers\GoogleCalendarController;
use App\Modules\Booking\Http\Controllers\PublicBookingController;
use App\Modules\Leads\Http\Controllers\AdminLeadValidationController;
use App\Modules\Leads\Http\Controllers\LeadController;
use App\Modules\SalesFunnel\Http\Controllers\FunnelController;
use Illuminate\Support\Facades\Route;

Route::get('/', static function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Public Booking Routes (slug & public ULID)
Route::get('/book/{bookingLink:slug}', [PublicBookingController::class, 'show'])->name('booking.public.show');
Route::post('/book/{bookingLink:slug}', [PublicBookingController::class, 'store'])->name('booking.public.store');
Route::get('/appointments/{appointment:ulid}', [PublicBookingController::class, 'confirmation'])->name('appointments.confirmation');
Route::post('/appointments/{appointment:ulid}/cancel', [PublicBookingController::class, 'cancel'])->name('appointments.cancel');

// Google Calendar Push Notification Webhook
Route::post('/webhooks/google-calendar', [GoogleCalendarController::class, 'webhook'])->name('webhooks.google-calendar');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // User Profile & Password
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Booking Links CRUD
    Route::resource('booking-links', BookingLinkController::class)->except(['show']);

    // Commercial Availability, Date Overrides & Google Calendar OAuth
    Route::get('/booking/availability', [AvailabilityRuleController::class, 'edit'])->name('booking.availability.edit');
    Route::put('/booking/availability', [AvailabilityRuleController::class, 'update'])->name('booking.availability.update');
    Route::post('/booking/availability/overrides', [AvailabilityRuleController::class, 'storeOverride'])->name('booking.availability.overrides.store');
    Route::delete('/booking/availability/overrides/{override}', [AvailabilityRuleController::class, 'destroyOverride'])->name('booking.availability.overrides.destroy');
    Route::get('/booking/google/connect', [GoogleCalendarController::class, 'redirect'])->name('booking.google.connect');
    Route::get('/booking/google/callback', [GoogleCalendarController::class, 'callback'])->name('booking.google.callback');
    Route::put('/booking/google/calendar', [GoogleCalendarController::class, 'updateCalendar'])->name('booking.google.calendar.update');
    Route::post('/booking/google/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('booking.google.disconnect');

    // Leads: list, manual creation & cross-commercial duplicate verifier
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/verify', [LeadController::class, 'verify'])->name('leads.verify');

    // Sales Funnel (strictly validated leads only)
    Route::get('/funnel', [FunnelController::class, 'index'])->name('funnel.index');
    Route::post('/funnel/deals', [FunnelController::class, 'store'])->name('funnel.deals.store');
    Route::get('/funnel/deals/{deal}', [FunnelController::class, 'show'])->name('funnel.deals.show');
    Route::put('/funnel/deals/{deal}', [FunnelController::class, 'update'])->name('funnel.deals.update');
    Route::post('/funnel/deals/{deal}/move', [FunnelController::class, 'moveStage'])->name('funnel.deals.move');
    Route::post('/funnel/deals/{deal}/activities', [FunnelController::class, 'logActivity'])->name('funnel.deals.activities.store');
    Route::post('/funnel/activities/{activity}/complete', [FunnelController::class, 'completeActivity'])->name('funnel.activities.complete');

    Route::middleware('role:'.RoleEnum::ADMIN->value)
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::view('/', 'admin.dashboard')->name('dashboard');

            Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

            Route::get('/leads', [AdminLeadValidationController::class, 'index'])->name('leads.index');
            Route::post('/leads/{lead}/validate', [AdminLeadValidationController::class, 'validateLead'])->name('leads.validate');
            Route::post('/leads/{lead}/reject', [AdminLeadValidationController::class, 'rejectLead'])->name('leads.reject');
            Route::post('/leads/{lead}/reassign', [AdminLeadValidationController::class, 'reassignLead'])->name('leads.reassign');
        });
});
