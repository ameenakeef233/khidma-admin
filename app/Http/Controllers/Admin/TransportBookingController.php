<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransportBooking;

class TransportBookingController extends Controller
{
    public function index()
    {
        $bookings = TransportBooking::with(['rider', 'driver'])->orderBy('created_at', 'desc')->paginate(20);
        return view('admin.transport-bookings.index', compact('bookings'));
    }

    public function show(TransportBooking $transportBooking)
    {
        return view('admin.transport-bookings.show', compact('transportBooking'));
    }

    public function destroy(TransportBooking $transportBooking)
    {
        $transportBooking->delete();
        return redirect()->route('transport-bookings.index')->with('success', 'Rekod dipadam.');
    }
}