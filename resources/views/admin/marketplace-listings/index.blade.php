
@extends('layouts.admin')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold">Marketplace Listings</h1>
        <p class="text-sm text-gray-500 mt-1">
            Manage products listed in the marketplace.
        </p>
    </div>

    <a href="{{ route('marketplace-listings.create') }}"
       class="px-5 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium">
        + Add Listing
    </a>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">

    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600">
            <tr>
                <th class="p-4 text-left">Product</th>
                <th class="p-4 text-left">Seller</th>
                <th class="p-4 text-left">Category</th>
                <th class="p-4 text-left">Price</th>
                <th class="p-4 text-left">Status</th>
                <th class="p-4 text-left">Actions</th>
            </tr>
        </thead>

        <tbody>
            @forelse($listings as $listing)
                <tr class="border-t hover:bg-gray-50">

                    <td class="p-4">
                        <div class="font-medium">{{ $listing->name }}</div>
                        <div class="text-xs text-gray-400">
                            {{ $listing->location ?? '-' }}
                        </div>
                    </td>

                    <td class="p-4">
                        {{ $listing->user->name ?? '-' }}
                    </td>

                    <td class="p-4">
                        {{ $listing->category ?? '-' }}
                    </td>

                    <td class="p-4">
                        RM {{ number_format((float) $listing->price, 2) }}
                    </td>

                    <td class="p-4">
                        <span class="px-2 py-1 rounded-full text-xs
                            {{ $listing->status === 'available'
                                ? 'bg-green-100 text-green-700'
                                : 'bg-gray-100 text-gray-600' }}">
                            {{ ucfirst($listing->status) }}
                        </span>
                    </td>

                    <td class="p-4">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('marketplace-listings.show', $listing) }}"
                               class="text-blue-600 hover:underline">
                                View
                            </a>

                            <a href="{{ route('marketplace-listings.edit', $listing) }}"
                               class="text-green-600 hover:underline">
                                Edit
                            </a>

                            <form method="POST"
                                action="{{ route('marketplace-listings.destroy', $listing) }}"
                                onsubmit="return confirm('Are you sure you want to delete this listing?')">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                    class="text-red-600 hover:underline">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-8 text-center text-gray-500">
                        No marketplace listings found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</div>

<div class="mt-5">
    {{ $listings->links() }}
</div>

@endsection
