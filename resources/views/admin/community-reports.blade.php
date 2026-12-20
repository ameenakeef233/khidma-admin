@extends('layouts.admin')
@section('content')
<h1 class="text-2xl font-bold mb-6">Community Reports</h1>
@if (!$available)
    <p class="bg-white p-6 rounded">The Community backend has not been deployed yet.</p>
@else
    <p class="mb-4 text-gray-600">Review reports before taking action through the existing user management workflow. Reports do not automatically change account permissions.</p>
    <div class="space-y-4">
        @forelse ($reports as $report)
            <article class="bg-white p-6 rounded shadow break-words">
                <div class="text-sm text-gray-600 mb-2"><x-admin-identifier :value="$report->id" /> · {{ $report->created_at }}</div>
                <p><strong>Reported account:</strong>
                    @if ($report->subject_id)
                        <a class="text-blue-700 underline" href="{{ route('users.show', $report->subject_id) }}">{{ $report->subject_name ?? 'Account' }}</a>
                    @else
                        Former account
                    @endif
                </p>
                <p class="text-sm text-gray-600">Reported by {{ $report->reporter_name ?? 'Former account' }}</p>
                <p class="mt-3 whitespace-pre-wrap">{{ $report->reason }}</p>
            </article>
        @empty
            <p class="bg-white p-6 rounded">No community reports.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
@endif
@endsection
