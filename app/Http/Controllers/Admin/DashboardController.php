<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\TransportBooking;
use App\Models\CarpoolRide;
use App\Models\DeliveryRequest;
use App\Models\MarketplaceListing;
use App\Models\DriverApplication;
use App\Models\SosAlert;
use App\Models\WithdrawalRequest;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => Profile::count(),
            'total_drivers' => Profile::where('role', 2)->count(),
            'active_drivers' => Profile::where('role', 2)->where('is_active', true)->count(),
            'pending_driver_applications' => DriverApplication::where('status', 'pending')->count(),
            'unresolved_sos' => SosAlert::where('resolved', false)->count(),
            'total_bookings' => TransportBooking::count(),
            'total_carpool_rides' => CarpoolRide::count(),
            'total_deliveries' => DeliveryRequest::count(),
            'total_listings' => MarketplaceListing::count(),
            'pending_withdrawals' => WithdrawalRequest::where('status', 'pending')->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}