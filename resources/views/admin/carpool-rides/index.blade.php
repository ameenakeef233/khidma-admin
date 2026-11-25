@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold mb-6">Carpool Rides</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">Driver</th>
                <th class="p-3">Destination</th>
                <th class="p-3">Seats available</th>
                <th class="p-3">Price per seat</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($rides as $ride)
            <tr class="border-t">
                <td class="p-3">
                    {{ $ride->driver->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $ride->destination_name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $ride->seats_remaining }} / {{ $ride->total_seats }}
                </td>

                <td class="p-3">
                    RM {{ number_format($ride->price_per_seat ?? 0, 2) }}
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                        {{ $ride->status }}
                    </span>
                </td>

                <td class="p-3">
                    <a href="{{ route('carpool-rides.show', $ride) }}"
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
    {{ $rides->links() }}
</div>
@endsection