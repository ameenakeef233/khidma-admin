
@extends('layouts.admin')

@section('content')

<div class="mb-6">
    <a href="{{ route('marketplace-listings.index') }}"
       class="text-sm text-gray-500 hover:text-gray-900">
        ← Back to Marketplace Listings
    </a>

    <h1 class="text-2xl font-bold mt-3">Add Marketplace Listing</h1>
    <p class="text-sm text-gray-500 mt-1">Create a new product listing.</p>
</div>

<div class="bg-white rounded-lg shadow p-6">

    <form method="POST" action="{{ route('marketplace-listings.store') }}">
        @csrf

        @include('admin.marketplace-listings._form', ['listing' => null])

        <div class="flex justify-end gap-3 mt-6 pt-5 border-t">
            <a href="{{ route('marketplace-listings.index') }}"
               class="px-5 py-2 rounded-lg border hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                class="px-5 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                Create Listing
            </button>
        </div>
    </form>

</div>

@endsection
