@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold mb-6">SOS Alerts</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">User</th>
                <th class="p-3">Location</th>
                <th class="p-3">Message</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($alerts as $alert)
            <tr class="border-t">
                <td class="p-3">
                    {{ $alert->user->name ?? '-' }}
                </td>

                <td class="p-3">
                    @if($alert->lat !== null && $alert->lng !== null)
                        {{ $alert->lat }}, {{ $alert->lng }}
                    @else
                        -
                    @endif
                </td>

                <td class="p-3">
                    {{ str_replace('_', ' ', $alert->reference_type) }} · <x-admin-identifier :value="$alert->reference_id" field="reference_id" />
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs
                        {{ ! $alert->resolved
                            ? 'bg-orange-100 text-orange-700'
                            : 'bg-green-100 text-green-700' }}">
                        {{ $alert->resolved ? 'resolved' : 'pending' }}
                    </span>
                </td>

                <td class="p-3 flex gap-2">
                    <a href="{{ route('sos-alerts.show', $alert) }}" class="text-blue-600">View</a>
                    @if(! $alert->resolved)
                        <form method="POST"
                              action="{{ route('sos-alerts.resolve', $alert) }}">
                            @csrf
                            <button class="text-green-600">
                                Resolve
                            </button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $alerts->links() }}
</div>
@endsection
