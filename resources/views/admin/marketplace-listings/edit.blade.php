@extends('layouts.admin')
@section('title','Edit listing')
@section('content')
<a class="admin-back" href="{{ route('marketplace-listings.show',$marketplaceListing) }}">← Listing details</a><div class="admin-heading"><div><p class="admin-eyebrow">Marketplace</p><h1>Edit listing</h1><p class="admin-description">Existing purchases keep their original seller, price and delivery agreement.</p></div></div>
@if($marketplaceListing->deal_method === 'cod')<div class="admin-flash error">This item uses an older delivery method. Select Meetup or Delivery and complete its condition and location to update its details.</div>@endif
<form method="POST" action="{{ route('marketplace-listings.update',$marketplaceListing) }}" class="admin-panel">@csrf @method('PUT')
<input type="hidden" name="expected_status" value="{{ $marketplaceListing->status }}">
@include('admin.marketplace-listings._form',['listing'=>$marketplaceListing])
<div class="flex gap-3 mt-6"><button class="admin-button">Save changes</button><a class="admin-button secondary" href="{{ route('marketplace-listings.show',$marketplaceListing) }}">Cancel</a></div></form>
@endsection
