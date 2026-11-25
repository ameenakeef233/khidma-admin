<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarpoolRide;

class CarpoolRideController extends Controller
{
    public function index()
    {
        $rides = CarpoolRide::with('driver')->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.carpool-rides.index', compact('rides'));
    }

    public function show(CarpoolRide $carpoolRide)
    {
        $carpoolRide->load('bookings.rider');

        return view('admin.carpool-rides.show', compact('carpoolRide'));
    }

    public function destroy(CarpoolRide $carpoolRide)
    {
        $carpoolRide->delete();

        return redirect()
            ->route('carpool-rides.index')
            ->with('success', 'Rekod dipadam.');
    }
}