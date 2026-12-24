<?php

use App\Http\Controllers\Admin\CarpoolRideController;
use App\Http\Controllers\Admin\CommunityReportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryRequestController;
use App\Http\Controllers\Admin\DriverApplicationController;
use App\Http\Controllers\Admin\MarketplaceListingController;
use App\Http\Controllers\Admin\MarketplaceOrderController;
use App\Http\Controllers\Admin\SosAlertController;
use App\Http\Controllers\Admin\TransportBookingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WithdrawalRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureAdministrator;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware(EnsureAdministrator::class)->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/community-reports', [CommunityReportController::class, 'index'])->name('community-reports.index');

        Route::resource('users', UserController::class)->except(['create', 'store']);

        Route::resource('driver-applications', DriverApplicationController::class)->only(['index', 'show']);
        Route::post('driver-applications/{driverApplication}/approve', [DriverApplicationController::class, 'approve'])->name('driver-applications.approve');
        Route::post('driver-applications/{driverApplication}/reject', [DriverApplicationController::class, 'reject'])->name('driver-applications.reject');

        Route::resource('sos-alerts', SosAlertController::class)->only(['index', 'show']);
        Route::post('sos-alerts/{sosAlert}/resolve', [SosAlertController::class, 'resolve'])->name('sos-alerts.resolve');

        Route::post('transport-bookings/{transportBooking}/cancel', [TransportBookingController::class, 'cancel'])->name('transport-bookings.cancel');
        Route::post('carpool-rides/{carpoolRide}/cancel', [CarpoolRideController::class, 'cancel'])->name('carpool-rides.cancel');
        Route::post('delivery-requests/{deliveryRequest}/cancel', [DeliveryRequestController::class, 'cancel'])->name('delivery-requests.cancel');
        Route::post('marketplace-orders/{marketplaceOrder}/cancel', [MarketplaceOrderController::class, 'cancel'])->name('marketplace-orders.cancel');
        Route::post('community-reports/{report}/review', [CommunityReportController::class, 'review'])->name('community-reports.review');
        Route::resource('transport-bookings', TransportBookingController::class)->only(['index', 'show', 'destroy']);
        Route::resource('carpool-rides', CarpoolRideController::class)->only(['index', 'show', 'destroy']);
        Route::resource('delivery-requests', DeliveryRequestController::class)->only(['index', 'show', 'destroy']);
        Route::resource('marketplace-listings', MarketplaceListingController::class)
            ->only(['index', 'show', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('marketplace-orders', MarketplaceOrderController::class)->only(['index', 'show']);

        Route::get('driver-earnings/{profile}', [WithdrawalRequestController::class, 'earnings'])->name('driver-earnings.show');
        Route::post('withdrawal-requests/{withdrawalRequest}/approve', [WithdrawalRequestController::class, 'approve'])->name('withdrawal-requests.approve');
        Route::resource('withdrawal-requests', WithdrawalRequestController::class)->only(['index', 'show']);
        Route::post('withdrawal-requests/{withdrawalRequest}/process', [WithdrawalRequestController::class, 'process'])->name('withdrawal-requests.process');
        Route::post('withdrawal-requests/{withdrawalRequest}/reject', [WithdrawalRequestController::class, 'reject'])->name('withdrawal-requests.reject');
    });
});

require __DIR__.'/auth.php';
