@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <a href="{{ route('marketplace-listings.index') }}" class="text-sm text-gray-500 hover:text-gray-900">
        ← Back to Marketplace Listings
    </a>

    <h1 class="text-2xl font-bold mt-3">Marketplace Listing</h1>
</div>

<div class="bg-white rounded shadow overflow-hidden">
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($marketplaceListing->getAttributes() as $key => $value)
                <div class="border rounded p-4">
                    <div class="text-xs text-gray-500 uppercase mb-1">
                        {{ str_replace('_', ' ', $key) }}
                    </div>

                    <div class="text-sm font-medium break-words">
                        @if(is_null($value))
                            -
                        @else
                            {{ $value }}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection