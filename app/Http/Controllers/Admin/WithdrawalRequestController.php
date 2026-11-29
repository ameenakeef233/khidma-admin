<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WithdrawalRequest;

class WithdrawalRequestController extends Controller
{
    public function index()
    {
        $withdrawals = WithdrawalRequest::with('driver')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return view('admin.withdrawal-requests.index', compact('withdrawals'));
    }

    public function show(WithdrawalRequest $withdrawalRequest)
    {
        $withdrawalRequest->load('driver');
        return view('admin.withdrawal-requests.show', compact('withdrawalRequest'));
    }

    public function process(WithdrawalRequest $withdrawalRequest)
    {
        $updated = WithdrawalRequest::whereKey($withdrawalRequest->getKey())
            ->where('status', 'pending')
            ->update(['status' => 'processed', 'processed_at' => now()]);
        if ($updated !== 1) {
            return redirect()->route('withdrawal-requests.index')
                ->withErrors(['withdrawal' => 'This withdrawal has already been resolved. Refresh the list.']);
        }
        return redirect()->route('withdrawal-requests.index')->with('success', 'Withdrawal diproses.');
    }

    public function reject(WithdrawalRequest $withdrawalRequest)
    {
        $updated = WithdrawalRequest::whereKey($withdrawalRequest->getKey())
            ->where('status', 'pending')->update(['status' => 'rejected']);
        if ($updated !== 1) {
            return redirect()->route('withdrawal-requests.index')
                ->withErrors(['withdrawal' => 'This withdrawal has already been resolved. Refresh the list.']);
        }
        return redirect()->route('withdrawal-requests.index')->with('success', 'Withdrawal ditolak.');
    }
}