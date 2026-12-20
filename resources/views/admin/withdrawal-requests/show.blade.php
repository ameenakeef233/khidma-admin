@extends('layouts.admin')
@section('content')
<a href="{{ route('withdrawal-requests.index') }}" class="text-blue-700 underline">← Withdrawals</a>
<h1 class="text-2xl font-bold mt-4">Review withdrawal</h1>
@foreach($errors->all() as $error)<div role="alert" class="mt-3 p-3 bg-red-100 text-red-800 rounded">{{ $error }}</div>@endforeach
<div class="bg-white rounded shadow p-6 my-5">
<h2 class="text-xl font-bold">RM {{ number_format($withdrawalRequest->amount,2) }} · {{ $withdrawalRequest->status==='processed'?'Paid out':ucfirst($withdrawalRequest->status) }}</h2>
<p class="my-2">{{ $withdrawalRequest->driver->name ?? 'Former driver' }}</p>
<a class="text-blue-700 underline" href="{{ route('driver-earnings.show',$withdrawalRequest->driver_id) }}">View driver's full earnings statement and source trips/orders</a>
<dl class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
@foreach(['bank_name'=>'Bank','account_number'=>'Account number','account_holder_name'=>'Account holder','id'=>'Request reference','created_at'=>'Requested at','approved_at'=>'Approved at','processed_at'=>'Paid at','payout_reference'=>'Transfer reference','review_note'=>'Review note','reviewed_by'=>'Reviewer ID'] as $field=>$label)
<div><dt class="text-gray-500 text-sm">{{ $label }}</dt><dd class="font-medium break-all">{{ $withdrawalRequest->$field ?? '—' }}</dd></div>
@endforeach</dl></div>
@include('admin.withdrawal-requests.summary')
@if($withdrawalRequest->status==='pending')
<form method="POST" action="{{ route('withdrawal-requests.approve',$withdrawalRequest) }}" class="bg-white rounded p-5 my-5">@csrf
<h2 class="font-bold mb-2">Approve request</h2><p class="mb-3 text-gray-600">Approval reserves funds. It does not send money or mark the transfer as paid.</p>
<label class="block">Note (optional)<textarea name="review_note" maxlength="1000" class="block w-full rounded border-gray-300">{{ old('review_note') }}</textarea></label>
<button class="mt-3 px-4 py-2 bg-green-700 text-white rounded">Approve withdrawal</button></form>
@endif
@if($withdrawalRequest->status==='approved')
<form method="POST" action="{{ route('withdrawal-requests.process',$withdrawalRequest) }}" class="bg-white rounded p-5 my-5">@csrf
<h2 class="font-bold mb-2">Record completed bank transfer</h2><p class="mb-3 text-gray-600">Transfer funds through your bank first. Only mark paid after the transfer succeeds.</p>
<label class="block">Bank transfer reference<input required name="payout_reference" maxlength="100" value="{{ old('payout_reference') }}" class="block w-full rounded border-gray-300"></label>
<label class="block mt-3">Note (optional)<textarea name="review_note" maxlength="1000" class="block w-full rounded border-gray-300">{{ old('review_note',$withdrawalRequest->review_note) }}</textarea></label>
<button class="mt-3 px-4 py-2 bg-green-700 text-white rounded">Mark transfer paid</button></form>
@endif
@if(in_array($withdrawalRequest->status,['pending','approved'],true))
<form method="POST" action="{{ route('withdrawal-requests.reject',$withdrawalRequest) }}" class="bg-white rounded p-5 my-5">@csrf
<h2 class="font-bold mb-2">Reject request</h2><label class="block">Reason shown to driver<textarea required name="review_note" maxlength="1000" class="block w-full rounded border-gray-300"></textarea></label>
<button class="mt-3 px-4 py-2 bg-red-700 text-white rounded">Reject & release reserved funds</button></form>
@endif
@endsection
