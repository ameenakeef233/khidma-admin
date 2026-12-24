@extends('layouts.admin')
@section('title','Community reports')
@section('content')
<div class="admin-heading"><div><p class="admin-eyebrow">Trust & support</p><h1>Community reports</h1><p class="admin-description">Review the report, record a decision and keep a clear history of your follow-up.</p></div></div>
@if(!$available)<div class="admin-panel">The Community backend has not been deployed yet.</div>
@else
<form method="GET" class="admin-filters"><label class="admin-search">Search<input name="search" value="{{ request('search') }}" placeholder="Account or report text"></label><label>Review status<select name="status"><option value="">All reports</option>@foreach(['open','resolved','dismissed'] as $status)<option @selected(request('status')===$status) value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></label><button class="admin-button">Apply filters</button><a class="admin-button secondary" href="{{ route('community-reports.index') }}">Reset</a></form>
@forelse($reports as $report)
<article class="admin-panel"><div class="flex flex-wrap justify-between gap-3 mb-4"><x-admin-identifier :value="$report->id" /><x-admin-status :value="$report->review_status ?? 'open'" /></div>
<p><strong>Reported account:</strong> @if($report->subject_id)<a class="admin-row-link" href="{{ route('users.show',$report->subject_id) }}">{{ $report->subject_name ?? 'Account' }} ↗</a>@else Former account @endif</p><p class="admin-description">Reported by {{ $report->reporter_name ?? 'Former account' }} · {{ \Carbon\Carbon::parse($report->created_at)->timezone(config('admin.timezone'))->format('d M Y, H:i') }} MYT</p><p class="my-5 whitespace-pre-wrap text-sm">{{ $report->reason }}</p>
@if($report->resolution_note ?? null)<div class="admin-flash success"><strong>Latest follow-up</strong><p>{{ $report->resolution_note }}</p></div>@endif
@if($reviewsAvailable)<details><summary class="admin-row-link cursor-pointer">Review report</summary><form method="POST" action="{{ route('community-reports.review',$report->id) }}" data-confirm="Save this report decision? Account permissions will stay unchanged.">@csrf<label>Decision<select name="status">@foreach(['open'=>'Keep open','resolved'=>'Resolved','dismissed'=>'Dismissed'] as $value=>$label)<option value="{{ $value }}" @selected(($report->review_status ?? 'open') === $value)>{{ $label }}</option>@endforeach</select></label><label>Internal follow-up note<textarea name="resolution_note" required maxlength="1000">{{ old('resolution_note') }}</textarea></label><button class="admin-button">Save review</button></form></details>@else<p class="admin-note">Review storage is unavailable. Ask the administrator to run the pending database update.</p>@endif
</article>
@empty<div class="admin-panel admin-empty"><h2>No matching reports</h2><p>New community reports appear here automatically.</p></div>@endforelse
<div class="admin-pagination">{{ $reports->links() }}</div>
@endif
@endsection
