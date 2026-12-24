@extends('layouts.admin')
@section('title','Dashboard')
@section('content')
<div class="admin-heading"><div><p class="admin-eyebrow">Your workspace</p><h1>Dashboard</h1><p class="admin-description">A current view of campus services and the requests that need your attention.</p></div><span class="admin-status is-good">Shared app data</span></div>
<div class="admin-kpi-grid">
@foreach([
    ['key'=>'sos','label'=>'Open SOS alerts','route'=>'sos-alerts.index','query'=>['status'=>'open'],'note'=>'Review and follow up first'],
    ['key'=>'applications','label'=>'Driver applications','route'=>'driver-applications.index','query'=>['status'=>'pending'],'note'=>'Waiting for your review'],
    ['key'=>'withdrawals','label'=>'Withdrawal requests','route'=>'withdrawal-requests.index','query'=>['status'=>'pending'],'note'=>'Pending balance verification'],
    ['key'=>'available_drivers','label'=>'Drivers available for jobs','route'=>'users.index','query'=>['role'=>2,'availability'=>'available'],'note'=>'Availability set in the app'],
] as $card)
<a class="admin-kpi {{ $card['key'] === 'sos' && $stats['sos'] > 0 ? 'is-urgent' : '' }}" href="{{ route($card['route'],$card['query']) }}"><p class="admin-eyebrow">{{ $card['label'] }}</p><strong>{{ $stats[$card['key']] === null ? '—' : number_format($stats[$card['key']]) }}</strong><small>{{ $stats[$card['key']] === null ? 'Data unavailable' : $card['note'] }} ↗</small></a>
@endforeach
</div>
<section class="admin-panel"><div class="admin-heading"><div><h2>Service overview</h2><p class="admin-description">Open and ongoing work. Completed and cancelled records stay in their service history.</p></div></div>
<div class="admin-summary-grid">
@foreach(['rides'=>['Private rides','transport-bookings.index'],'carpool'=>['Carpool rides','carpool-rides.index'],'delivery'=>['Deliveries','delivery-requests.index'],'orders'=>['Marketplace orders','marketplace-orders.index'],'listings'=>['Available listings','marketplace-listings.index'],'users'=>['Campus accounts','users.index']] as $key => [$label,$route])
<a href="{{ route($route) }}" class="admin-kpi"><p class="admin-eyebrow">{{ $label }}</p><strong>{{ $stats[$key] === null ? '—' : number_format($stats[$key]) }}</strong><small>View records ↗</small></a>
@endforeach
</div></section>
<section class="admin-panel"><h2>Verified earnings & payouts</h2><p class="admin-description mb-5">Earnings come from settled service records. Reimbursements and transfer details remain in each driver's statement.</p><div class="admin-summary-grid">
@foreach(['verified_earnings'=>'Verified driver earnings','awaiting_transfer'=>'Approved · awaiting transfer','paid_out'=>'Recorded bank transfers'] as $key=>$label)<div class="admin-kpi"><p class="admin-eyebrow">{{ $label }}</p><strong class="!text-xl">{{ $stats[$key] === null ? '—' : 'RM '.number_format($stats[$key],2) }}</strong><small>{{ $stats[$key] === null ? 'Data unavailable' : 'From shared service records' }}</small></div>@endforeach
</div><a href="{{ route('withdrawal-requests.index') }}" class="admin-row-link">Review withdrawals and transfer records ↗</a></section>
@endsection
