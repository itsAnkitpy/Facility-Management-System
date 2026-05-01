<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\StripeWebhookController;

Route::get('/', [LandingPageController::class, 'index']);
Route::get('/staff', [LandingPageController::class, 'staffPortal'])->name('tenant.staff');

// Stripe Webhook (must be POST, will be excluded from CSRF in middleware)
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

// Kiosk Device Registration (requires authentication)
Route::prefix('kiosk')->group(function () {
    Route::get('/register', [App\Http\Controllers\KioskRegistrationController::class, 'showRegistrationForm'])
        ->name('kiosk.register');
    Route::post('/register', [App\Http\Controllers\KioskRegistrationController::class, 'register'])
        ->name('kiosk.register.store');
    Route::get('/register/success', [App\Http\Controllers\KioskRegistrationController::class, 'success'])
        ->name('kiosk.register.success');
    // Protected routes (kiosk.auth middleware)
    Route::middleware(['kiosk.auth'])->group(function () {
        Route::get('/', App\Livewire\Kiosk\Home::class)->defaults('context', 'kiosk')->name('kiosk.home');
        Route::get('/track', App\Livewire\Kiosk\TrackBooking::class)->defaults('context', 'kiosk')->name('kiosk.track');

        // Multi-day booking selection (includes single-day option via toggle)
        Route::get('/facility/{facility}', App\Livewire\Kiosk\SelectMultiDay::class)->defaults('context', 'kiosk')->name('kiosk.select-slot');

        // Legacy single-day route (in case SelectMultiDay redirects here for single-day flow)
        Route::get('/facility/{facility}/single', App\Livewire\Kiosk\SelectSlot::class)->defaults('context', 'kiosk')->name('kiosk.select-slot-single');

        Route::get('/verify', App\Livewire\Kiosk\VerifyOTP::class)->defaults('context', 'kiosk')->name('kiosk.verify-otp');
        Route::get('/create-booking', App\Livewire\Kiosk\CreateBooking::class)->defaults('context', 'kiosk')->name('kiosk.create-booking');
        Route::get('/booking/{publicId}/success', App\Livewire\Kiosk\BookingSuccess::class)->defaults('context', 'kiosk')->name('kiosk.booking.success');
        Route::get('/booking/{publicId}/cancel', App\Livewire\Kiosk\BookingCancel::class)->defaults('context', 'kiosk')->name('kiosk.booking.cancel');

        // Resident Registration (not shared with dashboard)
        Route::get('/resident/register', App\Livewire\Kiosk\CreateResidentRegistration::class)->name('kiosk.resident.register');
        Route::get('/resident/register/{id}/success', App\Livewire\Kiosk\ResidentRegistrationSuccess::class)->name('kiosk.resident.register.success');
        Route::get('/resident/register/update', App\Livewire\Kiosk\UpdateRegistration::class)->name('kiosk.resident.register.update');

        // Issue Reporting (context = kiosk)
        Route::get('/issue/report', App\Livewire\Kiosk\CreateIssue::class)->defaults('context', 'kiosk')->name('kiosk.issue.report');
        Route::get('/issue/{id}/success', App\Livewire\Kiosk\IssueSuccess::class)->name('kiosk.issue.success');
        Route::get('/issue/track', App\Livewire\Kiosk\TrackIssue::class)->defaults('context', 'kiosk')->name('kiosk.issue.track');
    });
});

// ==========================================================
// PHASE 3: USER DASHBOARD ROUTES (Residents)
// ==========================================================
// Login: Everyone uses /admin/login (Filament)
// - Staff stay in admin panel
// - Residents get redirected to /dashboard by RedirectResidentsFromAdmin middleware

// Signup (public, guests only - logged-in users go to dashboard)
Route::get('/signup', App\Livewire\Auth\Signup::class)
    ->middleware('guest')
    ->name('signup');

// Resident Login (public, guests only)
Route::get('/resident/login', App\Livewire\Auth\ResidentLogin::class)
    ->middleware('guest')
    ->name('resident.login');

// /login alias — resolves to resident login so framework/package defaults work
Route::get('/login', fn () => redirect()->route('resident.login'))
    ->middleware('guest')
    ->name('login');

// Logout route for user dashboard
Route::post('/logout', function () {
    \Illuminate\Support\Facades\Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// User Dashboard (authenticated residents only)
Route::middleware(['auth', 'dashboard.access'])->prefix('dashboard')->group(function () {
    // Main dashboard - always accessible to authenticated users
    Route::get('/', App\Livewire\User\Dashboard::class)->name('user.dashboard');

    // Registration management - dedicated dashboard component (always accessible, even for pending users)
    Route::get('/registration', App\Livewire\User\UpdateRegistration::class)->name('user.registration');
    Route::get('/profile', App\Livewire\User\UserProfile::class)->name('user.profile');

    // Protected modules (requires active status)
    // Phase 3: Reuse Kiosk components for authenticated users
    Route::middleware(['user.active'])->group(function () {
        // Booking flow - reuse kiosk components (context = dashboard)
        Route::get('/book', App\Livewire\Kiosk\Home::class)->defaults('context', 'dashboard')->name('user.booking');
        Route::get('/book/facility/{facility}', App\Livewire\Kiosk\SelectMultiDay::class)->defaults('context', 'dashboard')->name('user.book.facility');
        Route::get('/book/facility/{facility}/single', App\Livewire\Kiosk\SelectSlot::class)->defaults('context', 'dashboard')->name('user.book.facility.single');
        Route::get('/book/verify', App\Livewire\Kiosk\VerifyOTP::class)->defaults('context', 'dashboard')->name('user.book.verify');
        Route::get('/book/create', App\Livewire\Kiosk\CreateBooking::class)->defaults('context', 'dashboard')->name('user.book.create');
        Route::get('/book/{publicId}/success', App\Livewire\Kiosk\BookingSuccess::class)->defaults('context', 'dashboard')->name('user.book.success');

        // My Bookings - reuse kiosk tracking (context = dashboard)
        Route::get('/bookings', App\Livewire\Kiosk\TrackBooking::class)->defaults('context', 'dashboard')->name('user.my-bookings');
        Route::get('/bookings/{publicId}/cancel', App\Livewire\Kiosk\BookingCancel::class)->defaults('context', 'dashboard')->name('user.booking.cancel');

        // Issue Reporting - reuse kiosk components (context = dashboard)
        // List-first: /issues = My Requests, /issues/report = Report form
        Route::get('/issues', App\Livewire\Kiosk\TrackIssue::class)->defaults('context', 'dashboard')->name('user.issues');
        Route::get('/issues/report', App\Livewire\Kiosk\CreateIssue::class)->defaults('context', 'dashboard')->name('user.issues.report');

        // Service Requests (FOB, Intercom, Move-in/out)
        Route::get('/requests', App\Livewire\User\MyRequests::class)->name('user.requests');
        Route::get('/requests/fob', App\Livewire\User\FobRequest::class)->name('user.requests.fob');
        Route::get('/requests/intercom', App\Livewire\User\IntercomRequest::class)->name('user.requests.intercom');
    });
});

// Public routes (no kiosk auth needed - accessed via email links)
Route::get('/quote/{token}', App\Livewire\Kiosk\VendorQuoteForm::class)->name('vendor.quote');
Route::get('/issue/{token}/quotes', App\Livewire\Kiosk\UserReviewQuotes::class)->name('kiosk.issue.review-quotes');