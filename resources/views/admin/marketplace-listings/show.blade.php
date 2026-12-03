
@extends('layouts.admin')

@section('content')

@error('listing')
    <div role="alert" class="mb-4 p-4 bg-red-100 text-red-800 rounded">{{ $message }}</div>
@enderror

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">

    <div>
        <a href="{{ route('marketplace-listings.index') }}"
           class="text-sm text-gray-500 hover:text-gray-900">
            ← Back to Marketplace Listings
        </a>

        <h1 class="text-2xl font-bold mt-3">Marketplace Listing Details</h1>
    </div>

    <div class="flex gap-3">

        <a href="{{ route('marketplace-listings.edit', $marketplaceListing) }}"
           class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
            Edit Listing
        </a>

        <form method="POST"
            action="{{ route('marketplace-listings.destroy', $marketplaceListing) }}"
            onsubmit="return confirm('Are you sure you want to delete this listing?')">

            @csrf
            @method('DELETE')

            <button type="submit"
                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                Delete
            </button>
        </form>

    </div>
</div>

<div class="bg-white rounded-lg shadow p-6">

    @if($marketplaceListing->image_url)
        <div class="mb-6">
            <img src="{{ $marketplaceListing->image_url }}"
                 alt="{{ $marketplaceListing->name }}"
                 class="w-48 h-48 object-cover rounded-lg border">
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

        @foreach($marketplaceListing->getAttributes() as $key => $value)

            <div class="border rounded-lg p-4">

                <div class="text-xs uppercase text-gray-500 mb-2">
                    {{ str_replace('_', ' ', $key) }}
                </div>

                <div class="text-sm font-medium break-words">
                    <x-admin-identifier :value="$value" :field="$key" />
                </div>

            </div>

        @endforeach

        <div class="border rounded-lg p-4">
            <div class="text-xs uppercase text-gray-500 mb-2">Seller</div>
            <div class="text-sm font-medium">
                {{ $marketplaceListing->user->name ?? '-' }}
            </div>
        </div>

    </div>

</div>

@endsection
