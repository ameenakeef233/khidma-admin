@extends('layouts.admin')
@section('title','Add listing')
@section('content')
<a class="admin-back" href="{{ route('marketplace-listings.index') }}">← Marketplace listings</a><div class="admin-heading"><div><p class="admin-eyebrow">Marketplace</p><h1>Add listing</h1><p class="admin-description">Choose a seller, item condition and actual location. Delivery options match the app.</p></div></div>
<form method="POST" action="{{ route('marketplace-listings.store') }}" class="admin-panel">@csrf
@include('admin.marketplace-listings._form',['listing'=>null])
<div class="flex gap-3 mt-6"><button class="admin-button">Create listing</button><a class="admin-button secondary" href="{{ route('marketplace-listings.index') }}">Cancel</a></div></form>
@endsection
