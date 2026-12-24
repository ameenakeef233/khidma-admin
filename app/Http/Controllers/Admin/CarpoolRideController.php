<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\CarpoolRide;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarpoolRideController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'carpool-rides');
    }

    public function show(CarpoolRide $carpoolRide, AdminRecords $records): View
    {
        return $records->show($carpoolRide, 'carpool-rides');
    }

    public function cancel(Request $request, CarpoolRide $carpoolRide, AdminActions $actions): RedirectResponse
    {
        $actions->cancel($request, 'carpool-rides', $carpoolRide);

        return redirect()->route('carpool-rides.show', $carpoolRide)->with('success', 'Cancelled. The record and its history have been preserved.');
    }

    public function destroy(Request $request, CarpoolRide $carpoolRide, AdminActions $actions): RedirectResponse
    {
        return redirect()->route('carpool-rides.show', $carpoolRide)->withErrors(['record' => 'Use Cancel with a reason for eligible requests. Service and payment history cannot be deleted.']);
    }
}
