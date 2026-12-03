@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <a href="{{ route('carpool-rides.index') }}" class="text-sm text-gray-500 hover:text-gray-900">
        ← Back to Carpool Rides
    </a>

    <h1 class="text-2xl font-bold mt-3">Carpool Ride</h1>
</div>

<div class="bg-white rounded shadow overflow-hidden">
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($carpoolRide->getAttributes() as $key => $value)
                <div class="border rounded p-4">
                    <div class="text-xs text-gray-500 uppercase mb-1">
                        {{ str_replace('_', ' ', $key) }}
                    </div>

                    <div class="text-sm font-medium break-words">
                        @if(is_null($value))
                            -
                        @else
                            <x-admin-identifier :value="$value" :field="$key" />
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<div class="bg-white rounded shadow overflow-x-auto mt-6 p-6">
    <h2 class="text-lg font-semibold mb-4">Passengers</h2>
    <table class="w-full text-sm text-left">
        <thead><tr><th>Booking ID</th><th>Passenger</th><th>Seats</th><th>Booking status</th><th>Journey status</th><th>Payment status</th></tr></thead>
        <tbody>
        @forelse($carpoolRide->bookings as $booking)
            <tr class="border-t">
                <td class="py-3"><x-admin-identifier :value="$booking->id" /></td>
                <td>{{ $booking->rider?->name ?? $booking->rider_id }}</td>
                <td>{{ $booking->seats_requested }}</td>
                <td>{{ $booking->status }}</td>
                <td>{{ str_replace('_', ' ', $booking->status === 'accepted' && in_array($carpoolRide->status, ['in_progress', 'completed', 'cancelled'], true) ? $carpoolRide->status : $booking->status) }}</td>
                <td>{{ $booking->payment_status }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-3 text-gray-500">No passenger bookings.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
