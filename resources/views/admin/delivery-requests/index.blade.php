@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold mb-6">Delivery Requests</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">Customer</th>
                <th class="p-3">Runner</th>
                <th class="p-3">Pickup</th>
                <th class="p-3">Delivery</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($deliveries as $delivery)
            <tr class="border-t">
                <td class="p-3">
                    {{ $delivery->user->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $delivery->driver->profile->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $delivery->pickup_location ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $delivery->delivery_location ?? '-' }}
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                        {{ $delivery->status }}
                    </span>
                </td>

                <td class="p-3">
                    <a href="{{ route('delivery-requests.show', $delivery) }}"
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
    {{ $deliveries->links() }}
</div>
@endsection