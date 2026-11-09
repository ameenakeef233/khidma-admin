@extends('layouts.admin')
@section('content')
<h1 class="text-2xl font-bold mb-6">Driver Applications</h1>
<div class="bg-white rounded shadow overflow-hidden">
<table class="w-full text-sm">
<thead class="bg-gray-50 text-left">
<tr><th class="p-3">Name</th><th class="p-3">Vehicle</th><th class="p-3">Plate</th><th class="p-3">Status</th><th class="p-3"></th></tr>
</thead>
<tbody>
@foreach($applications as $app)
<tr class="border-t">
<td class="p-3">{{ $app->profile->name ?? '-' }}</td>
<td class="p-3">{{ $app->vehicle_model }}</td>
<td class="p-3">{{ $app->plate_number }}</td>
<td class="p-3">
<span class="px-2 py-1 rounded text-xs {{ $app->status=='pending' ? 'bg-orange-100 text-orange-700' : ($app->status=='approved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') }}">{{ $app->status }}</span>
</td>
<td class="p-3 flex gap-2">
@if($app->status == 'pending')
<form method="POST" action="{{ route('driver-applications.approve', $app) }}"><@csrf<button class="text-green-600">Approve</button></form>
<form method="POST" action="{{ route('driver-applications.reject', $app) }}">@csrf<button class="text-red-600">Reject</button></form>
@endif
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="mt-4">{{ $applications->links() }}</div>
@endsection