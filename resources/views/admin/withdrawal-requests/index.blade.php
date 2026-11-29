@extends('layouts.admin')

@section('content')
@error('withdrawal')
    <div role="alert" class="mb-4 p-4 bg-red-100 text-red-800 rounded">{{ $message }}</div>
@enderror
<h1 class="text-2xl font-bold mb-6">Withdrawal Requests</h1>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">User</th>
                <th class="p-3">Amount</th>
                <th class="p-3">Bank</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>

        <tbody>
            @foreach($withdrawals as $withdrawal)
            <tr class="border-t">
                <td class="p-3">
    {{ $withdrawal->driver->name ?? '-' }}
                </td>

                <td class="p-3">
                    RM {{ number_format($withdrawal->amount, 2) }}
                </td>

                <td class="p-3">
                    {{ $withdrawal->bank_name ?? '-' }}
                </td>

                <td class="p-3">
                    <span class="px-2 py-1 rounded text-xs
                        {{ $withdrawal->status == 'pending'
                            ? 'bg-orange-100 text-orange-700'
                            : ($withdrawal->status == 'processed'
                                ? 'bg-green-100 text-green-700'
                                : 'bg-red-100 text-red-700') }}">
                        {{ $withdrawal->status }}
                    </span>
                </td>

                <td class="p-3 flex gap-2">
                    @if($withdrawal->status == 'pending')

                        <form method="POST"
                              action="{{ route('withdrawal-requests.process', $withdrawal) }}">
                            @csrf
                            <button class="text-green-600">
                                Process
                            </button>
                        </form>

                        <form method="POST"
                              action="{{ route('withdrawal-requests.reject', $withdrawal) }}">
                            @csrf
                            <button class="text-red-600">
                                Reject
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
    {{ $withdrawals->links() }}
</div>
@endsection