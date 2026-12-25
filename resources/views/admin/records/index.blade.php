@extends('layouts.admin')
@section('title', $definition['title'])
@section('content')
<div class="admin-heading">
    <div><p class="admin-eyebrow">Operations</p><h1>{{ $definition['title'] }}</h1><p class="admin-description">{{ number_format($records->total()) }} matching records · {{ number_format($total) }} total</p></div>
    @if($module === 'marketplace-listings')<a class="admin-button" href="{{ route('marketplace-listings.create') }}">+ Add listing</a>@endif
</div>
<form method="GET" class="admin-filters" aria-label="Filter records">
    @if(request('person'))<input type="hidden" name="person" value="{{ request('person') }}">@endif
    <label class="admin-search">Search<input name="search" value="{{ request('search') }}" placeholder="Name, location or reference" maxlength="160"></label>
    <label>Status<select name="status"><option value="">All statuses</option>@foreach($definition['statuses'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ \App\AdminRecords::label($status) }}</option>@endforeach</select></label>
    @if($module==='marketplace-orders')<label>Order type<select name="order_type">@foreach(['purchase'=>'Purchases','chat'=>'Chat only','all'=>'All records'] as $value=>$label)<option value="{{ $value }}" @selected(request('order_type','purchase')===$value)>{{ $label }}</option>@endforeach</select></label>@endif
    @if($hasPayment)<label>Payment<select name="payment_status"><option value="">All payments</option>@foreach(['unpaid','pending','paid','failed','refunded','cancelled'] as $status)<option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ \App\AdminRecords::label($status) }}</option>@endforeach</select></label>@endif
    <label>From<input type="date" name="from" value="{{ request('from') }}"></label>
    <label>To<input type="date" name="to" value="{{ request('to') }}"></label>
    <button class="admin-button" type="submit">Apply filters</button><a class="admin-button secondary" href="{{ route($module.'.index') }}">Reset</a>
</form>
<div class="admin-table-wrap"><table class="admin-table">
    <thead><tr>@foreach($definition['columns'] as $label)<th>{{ $label }}</th>@endforeach<th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>@forelse($records as $record)<tr>
        @foreach($definition['columns'] as $field => $label)
            @php($value = \App\AdminRecords::cell($record, $field))
            <td>
                @if(in_array($field, ['status','payment_status'], true))<x-admin-status :value="$value" />
                @elseif($field === 'resolved')<x-admin-status :value="$value ? 'resolved' : 'open_sos'" />
                @elseif(in_array($field, ['fare','price','amount','price_per_seat','shipping_charge','order_total'], true))<span class="admin-money">RM {{ number_format((float)$value,2) }}</span>
                @elseif(in_array($field, ['created_at','departure_at'], true)){{ $value ? \Carbon\Carbon::parse($value)->timezone(config('admin.timezone'))->format('d M Y, H:i') : 'Not recorded' }}
                @else{{ $value ?? 'Not recorded' }}@endif
                @if($loop->first)<div class="admin-reference"><x-admin-identifier :value="$record->id" /></div>@endif
            </td>
        @endforeach
        <td><a class="admin-row-link" href="{{ route($module.'.show', $record) }}">View details <span aria-hidden="true">↗</span></a></td>
    </tr>@empty<tr><td colspan="{{ count($definition['columns']) + 1 }}"><div class="admin-empty"><h2>No matching records</h2><p>Try a different search or clear your filters.</p><a class="admin-button secondary" href="{{ route($module.'.index') }}">Clear filters</a></div></td></tr>@endforelse</tbody>
</table></div>
<div class="admin-pagination">{{ $records->links() }}</div>
@endsection
