@extends('layouts.admin')
@section('content')
<h1 class="text-2xl font-bold mb-2">Withdrawals</h1>
<p class="text-gray-600 mb-6">Review the driver's verified online balance, approve the request, then record the completed bank transfer.</p>
@foreach($errors->all() as $error)<div role="alert" class="mb-3 p-3 bg-red-100 text-red-800 rounded">{{ $error }}</div>@endforeach
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
@foreach(['pending'=>'Pending review','approved'=>'Approved · awaiting transfer','paid'=>'Total paid out'] as $key=>$label)
<div class="bg-white p-5 rounded shadow"><p class="text-sm text-gray-500">{{ $label }}</p><p class="text-2xl font-bold">RM {{ number_format($totals->$key,2) }}</p></div>
@endforeach
</div>
<form method="GET" class="mb-4 flex gap-3 items-center">
<label for="status">Status</label><select id="status" name="status" class="rounded border-gray-300">
<option value="">All requests</option>@foreach(['pending','approved','processed','rejected','cancelled'] as $value)<option value="{{ $value }}" @selected($status===$value)>{{ $value==='processed'?'Paid out':ucfirst($value) }}</option>@endforeach
</select><button class="px-4 py-2 bg-gray-900 text-white rounded">Filter</button>
</form>
<div class="bg-white rounded shadow overflow-x-auto"><table class="w-full text-sm"><thead class="bg-gray-50 text-left"><tr>
<th class="p-3">Driver</th><th class="p-3">Amount</th><th class="p-3">Bank</th><th class="p-3">Requested</th><th class="p-3">Status</th><th class="p-3">Review</th>
</tr></thead><tbody>
@forelse($withdrawals as $w)<tr class="border-t">
<td class="p-3"><a class="text-blue-700 underline" href="{{ route('driver-earnings.show',$w->driver_id) }}">{{ $w->driver->name ?? 'Former driver' }}</a></td>
<td class="p-3 font-semibold">RM {{ number_format($w->amount,2) }}</td><td class="p-3">{{ $w->bank_name }} · •••• {{ substr($w->account_number,-4) }}</td>
<td class="p-3">{{ $w->created_at->format('d M Y H:i') }}</td>
<td class="p-3"><span class="px-2 py-1 rounded {{ $w->status==='pending'?'bg-red-100 text-red-800':($w->status==='processed'?'bg-green-100 text-green-800':'bg-orange-100 text-orange-800') }}">{{ $w->status==='processed'?'Paid out':ucfirst($w->status) }}</span></td>
<td class="p-3"><a class="font-semibold text-blue-700 underline" href="{{ route('withdrawal-requests.show',$w) }}">View & review</a></td></tr>
@empty<tr><td colspan="6" class="p-6 text-center text-gray-500">No withdrawal requests for this status.</td></tr>@endforelse
</tbody></table></div><div class="mt-4">{{ $withdrawals->links() }}</div>
@endsection
