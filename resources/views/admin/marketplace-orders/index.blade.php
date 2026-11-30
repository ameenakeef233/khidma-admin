@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold mb-6">Marketplace Orders</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">Buyer</th>
                <th class="p-3">Product</th>
                <th class="p-3">Seller</th>
                <th class="p-3">Total</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($orders as $order)
            <tr class="border-t">
                <td class="p-3">
                    {{ $order->buyer->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $order->item->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $order->seller->name ?? '-' }}
                </td>

                <td class="p-3">
                    RM {{ number_format($order->amount ?? 0, 2) }}
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                        {{ $order->status }}
                    </span>
                </td>

                <td class="p-3">
                    <a href="{{ route('marketplace-orders.show', $order) }}"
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
    {{ $orders->links() }}
</div>
@endsection
