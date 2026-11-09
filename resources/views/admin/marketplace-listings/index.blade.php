@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold mb-6">Marketplace Listings</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">Product</th>
                <th class="p-3">Seller</th>
                <th class="p-3">Category</th>
                <th class="p-3">Price</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($listings as $listing)
            <tr class="border-t">
                <td class="p-3">
                    {{ $listing->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $listing->user->name ?? '-' }}
                </td>

                <td class="p-3">
                    {{ $listing->category ?? '-' }}
                </td>

                <td class="p-3">
                    RM {{ number_format($listing->price ?? 0, 2) }}
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                        {{ $listing->status ?? 'active' }}
                    </span>
                </td>

                <td class="p-3">
                    <a href="{{ route('marketplace-listings.show', $listing) }}"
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
    {{ $listings->links() }}
</div>
@endsection