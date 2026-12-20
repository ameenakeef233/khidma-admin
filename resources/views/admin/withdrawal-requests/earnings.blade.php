@extends('layouts.admin')
@section('content')
<a href="{{ route('withdrawal-requests.index') }}" class="text-blue-700 underline">← Withdrawals</a>
<h1 class="text-2xl font-bold mt-4">{{ $profile->name }} · Earnings statement</h1>
@include('admin.withdrawal-requests.summary')
<p class="text-gray-600 mb-5">Only settled transactions appear. Cash is already held by the provider; only verified online credits fund withdrawals. Item reimbursements are separate from earnings.</p>
<div class="bg-white rounded overflow-x-auto"><table class="w-full text-sm"><thead class="bg-gray-50 text-left"><tr><th class="p-3">Date</th><th class="p-3">Source / customer</th><th class="p-3">References</th><th class="p-3">Payment</th><th class="p-3">Earnings</th><th class="p-3">Reimbursement</th></tr></thead><tbody>
@forelse($entries as $entry)<tr class="border-t"><td class="p-3">{{ $entry->source_at }}</td><td class="p-3">{{ $entry->title }}<br>{{ $entry->counterparty_name }}<br>{{ $entry->pickup }} {{ $entry->destination?'→ '.$entry->destination:'' }}</td>
<td class="p-3 break-all">
@php($routeName = ['transport'=>'transport-bookings.show','carpool'=>'carpool-rides.show','delivery'=>'delivery-requests.show','marketplace'=>'marketplace-orders.show'][$entry->source_type])
<a class="text-blue-700 underline" href="{{ route($routeName,$entry->reference_id) }}">{{ $entry->source_type }} · {{ $entry->source_id }}</a>
@if($entry->related_order_id)<br><a class="text-blue-700 underline" href="{{ route('marketplace-orders.show',$entry->related_order_id) }}">Related order {{ $entry->related_order_id }}</a>@endif
</td><td class="p-3">{{ $entry->payment_method==='toyyibpay'?'Online':ucfirst($entry->payment_method) }}</td>
<td class="p-3">RM {{ number_format($entry->earned_amount,2) }}</td><td class="p-3">RM {{ number_format($entry->reimbursement_amount,2) }}</td></tr>
@empty<tr><td colspan="6" class="p-6 text-gray-500">No settled income yet.</td></tr>@endforelse
</tbody></table></div><div class="my-4">{{ $entries->links() }}</div>
<h2 class="text-xl font-bold mt-6">Withdrawal history</h2>
@forelse($withdrawals as $w)<a href="{{ route('withdrawal-requests.show',$w) }}" class="block bg-white p-4 rounded mt-2">RM {{ number_format($w->amount,2) }} · {{ $w->status==='processed'?'Paid out':ucfirst($w->status) }} · {{ $w->created_at->format('d M Y H:i') }}</a>@empty<p class="mt-3">No withdrawals.</p>@endforelse
@endsection
