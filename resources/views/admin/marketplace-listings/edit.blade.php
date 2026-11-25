
@extends('layouts.admin')

@section('content')

<div class="mb-6">
    <a href="{{ route('marketplace-listings.show', $marketplaceListing) }}"
       class="text-sm text-gray-500 hover:text-gray-900">
        ← Back to Listing
    </a>

    <h1 class="text-2xl font-bold mt-3">Edit Marketplace Listing</h1>
    <p class="text-sm text-gray-500 mt-1">
        Update the product information.
    </p>
</div>

<div class="bg-white rounded-lg shadow p-6">

    <form method="POST"
        action="{{ route('marketplace-listings.update', $marketplaceListing) }}">

        @csrf
        @method('PUT')

        @include('admin.marketplace-listings._form', [
            'listing' => $marketplaceListing
        ])

        <div class="flex justify-end gap-3 mt-6 pt-5 border-t">
            <a href="{{ route('marketplace-listings.show', $marketplaceListing) }}"
               class="px-5 py-2 rounded-lg border hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                class="px-5 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                Save Changes
            </button>
        </div>

    </form>

</div>

@endsection
