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
        $withdrawalRequest->update(['status' => 'processed', 'processed_at' => now()]);
        return redirect()->route('withdrawal-requests.index')->with('success', 'Withdrawal diproses.');
    }

    public function reject(WithdrawalRequest $withdrawalRequest)
    {
        $withdrawalRequest->update(['status' => 'rejected']);
        return redirect()->route('withdrawal-requests.index')->with('success', 'Withdrawal ditolak.');
    }
}