<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\TransportBooking;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransportBookingController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'transport-bookings');
    }

    public function show(TransportBooking $transportBooking, AdminRecords $records): View
    {
        return $records->show($transportBooking, 'transport-bookings');
    }

    public function cancel(Request $request, TransportBooking $transportBooking, AdminActions $actions): RedirectResponse
    {
        $actions->cancel($request, 'transport-bookings', $transportBooking);

        return redirect()->route('transport-bookings.show', $transportBooking)->with('success', 'Cancelled. The record and its history have been preserved.');
    }

    public function destroy(Request $request, TransportBooking $transportBooking, AdminActions $actions): RedirectResponse
    {
        return redirect()->route('transport-bookings.show', $transportBooking)->withErrors(['record' => 'Use Cancel with a reason for eligible requests. Service and payment history cannot be deleted.']);
    }
}
