@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold mb-6">Transport Bookings</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">User</th>
                <th class="p-3">Driver</th>
                <th class="p-3">Pickup</th>
                <th class="p-3">Destination</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($bookings as $booking)
            <tr class="border-t">
                <td class="p-3">
                    {{ $booking->rider->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $booking->driver->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $booking->pickup_name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $booking->destination_name ?? '-' }}
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                        {{ $booking->status }}
                    </span>
                </td>

                <td class="p-3">
                    <a href="{{ route('transport-bookings.show', $booking) }}"
                       class="text-blue-600">
                        View
                    </a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $bookings->links() }}
</div>
@endsection