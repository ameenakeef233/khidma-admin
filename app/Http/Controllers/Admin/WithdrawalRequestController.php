<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\WithdrawalRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WithdrawalRequestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'processed', 'rejected', 'cancelled'])], 'search' => ['nullable', 'string', 'max:160']]);
        $status = $validated['status'] ?? null;
        $term = trim($validated['search'] ?? '');
        $withdrawals = WithdrawalRequest::with('driver')
            ->when($term, fn ($query) => $query->where(fn ($q) => $q->whereRaw('LOWER(CAST(id AS TEXT)) LIKE ?', ['%'.mb_strtolower($term).'%'])->orWhereHas('driver', fn ($person) => $person->whereLike('name', '%'.$term.'%'))))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $totals = DB::table('withdrawal_requests')->selectRaw("COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END),0) as pending, COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END),0) as approved, COALESCE(SUM(CASE WHEN status = 'processed' THEN amount ELSE 0 END),0) as paid")->first();

        return view('admin.withdrawal-requests.index', compact('withdrawals', 'totals', 'status'));
    }

    public function show(WithdrawalRequest $withdrawalRequest): View
    {
        $withdrawalRequest->load('driver');
        $summary = $this->driverSummary($withdrawalRequest->driver_id);

        return view('admin.withdrawal-requests.show', compact('withdrawalRequest', 'summary'));
    }

    public function earnings(Profile $profile): View
    {
        $summary = $this->driverSummary($profile->id);
        $entries = DB::table('earnings_ledger')->where('beneficiary_id', $profile->id)
            ->orderByDesc('source_at')->orderBy('id')->paginate(30, ['*'], 'earnings_page')->withQueryString();
        $withdrawals = WithdrawalRequest::where('driver_id', $profile->id)->orderByDesc('created_at')->orderByDesc('id')->paginate(15, ['*'], 'withdrawals_page')->withQueryString();

        return view('admin.withdrawal-requests.earnings', compact('profile', 'summary', 'entries', 'withdrawals'));
    }

    public function approve(Request $request, WithdrawalRequest $withdrawalRequest): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        $this->transition($request, $withdrawalRequest, ['pending'], [
            'status' => 'approved', 'approved_at' => now(), 'review_note' => $data['review_note'] ?? null,
        ], true);

        return redirect()->route('withdrawal-requests.show', $withdrawalRequest)->with('success', 'Withdrawal approved. Record the bank transfer after it has been completed.');
    }

    public function process(Request $request, WithdrawalRequest $withdrawalRequest): RedirectResponse
    {
        if (is_string($request->input('payout_reference'))) {
            $request->merge(['payout_reference' => strtoupper(trim($request->input('payout_reference')))]);
        }
        $data = $request->validate([
            'payout_reference' => ['required', 'string', 'max:100', Rule::unique('withdrawal_requests', 'payout_reference')],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);
        try {
            $this->transition($request, $withdrawalRequest, ['approved'], [
                'status' => 'processed', 'processed_at' => now(), 'payout_reference' => $data['payout_reference'],
                'review_note' => $data['review_note'] ?? $withdrawalRequest->review_note,
            ], true);
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23505', '23000'], true)) {
                throw ValidationException::withMessages(['payout_reference' => 'This transfer reference has already been recorded.']);
            }
            throw $exception;
        }

        return redirect()->route('withdrawal-requests.show', $withdrawalRequest)->with('success', 'Bank transfer recorded. The driver can now see the paid withdrawal and transfer reference.');
    }

    public function reject(Request $request, WithdrawalRequest $withdrawalRequest): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);
        $this->transition($request, $withdrawalRequest, ['pending', 'approved'], [
            'status' => 'rejected', 'review_note' => $data['review_note'],
        ]);

        return redirect()->route('withdrawal-requests.show', $withdrawalRequest)->with('success', 'Withdrawal rejected. Its reserved amount is available to the driver again.');
    }

    /** @param array<int,string> $allowed @param array<string,mixed> $changes */
    private function transition(Request $request, WithdrawalRequest $withdrawal, array $allowed, array $changes, bool $checkBalance = false): void
    {
        DB::transaction(function () use ($request, $withdrawal, $allowed, $changes, $checkBalance): void {
            $profile = Profile::whereKey($withdrawal->driver_id)->lockForUpdate()->first();
            $locked = WithdrawalRequest::whereKey($withdrawal->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $allowed, true)) {
                throw ValidationException::withMessages(['withdrawal' => 'This withdrawal has already changed or must be approved first. Refresh the request.']);
            }
            if ($checkBalance) {
                if (! $profile || (int) $profile->role !== 2) {
                    throw ValidationException::withMessages(['withdrawal' => 'This account is no longer an approved driver.']);
                }
                $summary = $this->driverSummary($locked->driver_id);
                if ($summary['unreserved_cents'] < 0) {
                    throw ValidationException::withMessages(['withdrawal' => 'Reserved withdrawals exceed verified online funds. Resolve the pending requests before approval or payout.']);
                }
            }
            $before = ['status' => $locked->status];
            $locked->forceFill($changes + ['reviewed_by' => (string) $request->user()->getAuthIdentifier(), 'reviewed_at' => now()])->save();
            AdminActions::record($request, 'withdrawal-requests', $locked->id, $changes['status'], $before, ['status' => $locked->status], $changes['review_note'] ?? null);
        }, 3);
    }

    /** @return array<string,int|float> */
    private function driverSummary(string $driverId): array
    {
        $income = DB::table('earnings_ledger')->where('beneficiary_id', $driverId)
            ->selectRaw("COALESCE(SUM(earned_amount),0) as earned, COALESCE(SUM(reimbursement_amount),0) as reimbursements, COALESCE(SUM(CASE WHEN payment_method = 'toyyibpay' THEN earned_amount + reimbursement_amount ELSE 0 END),0) as online, COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN earned_amount + reimbursement_amount ELSE 0 END),0) as cash")->first();
        $withdrawals = DB::table('withdrawal_requests')->where('driver_id', $driverId)
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END),0) as pending, COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END),0) as approved, COALESCE(SUM(CASE WHEN status = 'processed' THEN amount ELSE 0 END),0) as paid")->first();
        $balanceCents = (int) round((float) $income->online * 100) - (int) round(((float) $withdrawals->pending + (float) $withdrawals->approved + (float) $withdrawals->paid) * 100);

        return ['earned' => (float) $income->earned, 'reimbursements' => (float) $income->reimbursements,
            'online' => (float) $income->online, 'cash' => (float) $income->cash,
            'pending' => (float) $withdrawals->pending, 'approved' => (float) $withdrawals->approved,
            'paid' => (float) $withdrawals->paid, 'available' => max(0, $balanceCents) / 100,
            'unreserved_cents' => $balanceCents];
    }
}
