@extends('layouts.admin')
@section('title', $definition['title'])
@section('content')
<a class="admin-back" href="{{ route($module.'.index') }}">← {{ $definition['title'] }}</a>
<div class="admin-heading"><div><p class="admin-eyebrow">Record details</p><h1>{{ $definition['title'] }}</h1><div class="flex flex-wrap gap-3 items-center mt-3"><x-admin-identifier :value="$record->id" /><x-admin-status :value="$module === 'sos-alerts' ? ($record->resolved ? 'resolved' : 'open_sos') : $record->status" /></div></div></div>
@if($module === 'driver-applications' && $record->status === 'pending')
<section class="admin-panel"><h2>Review application</h2><p class="admin-description">Review the applicant and vehicle before granting driver access.</p>
<div class="admin-action-grid"><form method="POST" action="{{ route('driver-applications.approve',$record) }}" data-confirm="Approve driver access for this applicant?">@csrf
<label>Review note (optional)<textarea name="reason" maxlength="1000">{{ old('reason') }}</textarea></label><button class="admin-button">Approve driver</button></form>
<form method="POST" action="{{ route('driver-applications.reject',$record) }}" data-confirm="Reject this driver application?">@csrf
<label>Reason shown to applicant<textarea name="reason" required maxlength="1000">{{ old('reason') }}</textarea></label><button class="admin-button danger">Reject application</button></form></div></section>
@endif
@if($module === 'sos-alerts' && ! $record->resolved)
<section class="admin-panel alert"><h2>Follow up on this SOS</h2><p>Contact the person and confirm they are safe before resolving the alert.</p>
<form method="POST" action="{{ route('sos-alerts.resolve',$record) }}" data-confirm="Confirm this SOS has been followed up and resolved?">@csrf
<label>Follow-up note<textarea name="reason" required maxlength="1000">{{ old('reason') }}</textarea></label><button class="admin-button">Mark resolved</button></form></section>
@endif
<div class="admin-summary-grid">@foreach($definition['columns'] as $field => $label)
@php
    $value = \App\AdminRecords::cell($record, $field);
@endphp
<section class="admin-panel compact"><p class="admin-eyebrow">{{ $label }}</p><p class="admin-value">@if(in_array($field,['status','payment_status'],true))<x-admin-status :value="$value" />@elseif(in_array($field,['fare','price','amount','price_per_seat','shipping_charge','order_total'],true))RM {{ number_format((float)$value,2) }}@elseif(in_array($field,['created_at','departure_at'],true) && $value){{ \Carbon\Carbon::parse($value)->timezone(config('admin.timezone'))->format('d M Y, H:i') }} MYT @elseif($field === 'resolved'){{ $value ? 'Resolved' : 'Open' }}@else{{ $value ?? 'Not recorded' }}@endif</p></section>
@endforeach</div>
@if($module === 'carpool-rides')
<section class="admin-panel"><h2>Passengers</h2><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Booking</th><th>Passenger</th><th>Seats</th><th>Booking status</th><th>Journey status</th><th>Payment</th></tr></thead><tbody>
@forelse($record->bookings as $booking)<tr><td><x-admin-identifier :value="$booking->id" /></td><td>{{ $booking->rider?->name ?? 'Former account' }}</td><td>{{ $booking->seats_requested }}</td><td><x-admin-status :value="$booking->status" /></td><td>{{ str_replace('_',' ',$booking->status === 'accepted' && in_array($record->status,['in_progress','completed','cancelled'],true) ? $record->status : $booking->status) }}</td><td><x-admin-status :value="$booking->payment_status" /></td></tr>@empty<tr><td colspan="6">No passenger bookings.</td></tr>@endforelse
</tbody></table></div></section>
@endif
@php
    $pickupValid = is_numeric($record->pickup_lat) && is_numeric($record->pickup_lng) && abs((float)$record->pickup_lat)<=90 && abs((float)$record->pickup_lng)<=180 && ((float)$record->pickup_lat!==0.0 || (float)$record->pickup_lng!==0.0);
    $destinationValid = is_numeric($record->destination_lat) && is_numeric($record->destination_lng) && abs((float)$record->destination_lat)<=90 && abs((float)$record->destination_lng)<=180 && ((float)$record->destination_lat!==0.0 || (float)$record->destination_lng!==0.0);
    $alertValid = is_numeric($record->lat) && is_numeric($record->lng) && abs((float)$record->lat)<=90 && abs((float)$record->lng)<=180 && ((float)$record->lat!==0.0 || (float)$record->lng!==0.0);
    $relatedRoute = ['transport_booking'=>'transport-bookings.show','delivery_request'=>'delivery-requests.show','carpool_ride'=>'carpool-rides.show','marketplace_order'=>'marketplace-orders.show'][$record->reference_type ?? ''] ?? null;
@endphp
<div class="flex flex-wrap gap-3 mb-5">
@if($pickupValid)<a class="admin-button secondary" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query={{ $record->pickup_lat }},{{ $record->pickup_lng }}">View pickup ↗</a>@endif
@if($destinationValid)<a class="admin-button secondary" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query={{ $record->destination_lat }},{{ $record->destination_lng }}">View destination ↗</a>@endif
@if($alertValid)<a class="admin-button secondary" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query={{ $record->lat }},{{ $record->lng }}">Open alert location ↗</a>@endif
@if($module==='sos-alerts' && $relatedRoute && $record->reference_id)<a class="admin-button secondary" href="{{ route($relatedRoute,$record->reference_id) }}">Open related booking ↗</a>@endif
</div>
@if(in_array($module,['transport-bookings','delivery-requests','carpool-rides','marketplace-orders'],true))
<section class="admin-panel"><h2>Manage request</h2><p class="admin-description">Cancellation is available before work starts and while payment is unpaid. Paid, completed or purchased records remain available for review.</p>
@if(in_array($record->status,['finding_driver','accepted','open','full','pending'],true) && in_array($record->payment_status,[null,'unpaid'],true) && $record->pickup_phase !== 'picked_up' && $record->item_cost === null)
<form method="POST" action="{{ route($module.'.cancel',$record) }}" data-confirm="Cancel this request and eligible linked bookings? The people involved will be notified.">@csrf
<input type="hidden" name="expected_status" value="{{ $record->status }}"><label>Reason shown to the people involved<textarea name="reason" required maxlength="1000">{{ old('reason') }}</textarea></label><button class="admin-button danger">Cancel request</button></form>
@else<p class="admin-note">This record is retained for activity and payment history.</p>@endif</section>
@endif
<details class="admin-panel"><summary class="admin-row-link cursor-pointer">Additional record information</summary><dl class="admin-detail-grid mt-6">
@foreach($record->getAttributes() as $field => $value)<div><dt>{{ ucfirst(str_replace('_',' ',$field)) }}</dt><dd>
@if(in_array($field, ['driver_id','rider_id','buyer_id','seller_id','user_id','triggered_by'],true) && $value)<a href="{{ route('users.show',$value) }}">View profile ↗</a><div class="mt-1"><x-admin-identifier :value="$value" :field="$field" /></div>
@elseif($field === 'delivery_request_id' && $value)<a href="{{ route('delivery-requests.show',$value) }}"><x-admin-identifier :value="$value" :field="$field" /></a>
@elseif($field === 'listing_id' && $value)<a href="{{ route('marketplace-listings.show',$value) }}"><x-admin-identifier :value="$value" :field="$field" /></a>
@elseif(str_ends_with($field, '_at') && $value){{ \Carbon\Carbon::parse($value)->timezone(config('admin.timezone'))->format('d M Y, H:i') }} MYT
@elseif(is_null($value))Not recorded
@elseif(is_scalar($value))<x-admin-identifier :value="$value" :field="$field" />
@else{{ json_encode($value) }}@endif
</dd></div>@endforeach</dl>
</details>
@if($history->isNotEmpty())<section class="admin-panel"><h2>Admin activity</h2><ol class="admin-timeline">@foreach($history as $entry)<li><strong>{{ \App\AdminRecords::label($entry->action) }}</strong><span>{{ \Carbon\Carbon::parse($entry->created_at)->timezone(config('admin.timezone'))->format('d M Y, H:i') }} MYT · Admin {{ $entry->actor_id }}</span>@if($entry->reason)<p>{{ $entry->reason }}</p>@endif</li>@endforeach</ol></section>@endif
@endsection
