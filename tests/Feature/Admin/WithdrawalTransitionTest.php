<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WithdrawalTransitionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Requires isolated SQLite memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        Schema::create('profiles', function (Blueprint $t): void {
            $t->string('id')->primary();
            $t->string('name');
            $t->integer('role');
        });
        Schema::create('earnings_ledger', function (Blueprint $t): void {
            $t->string('id')->primary();
            $t->string('beneficiary_id');
            $t->string('source_type');
            $t->string('source_id');
            $t->string('reference_id');
            $t->string('related_order_id')->nullable();
            $t->string('title');
            $t->string('counterparty_name');
            $t->string('pickup')->nullable();
            $t->string('destination')->nullable();
            $t->decimal('earned_amount', 12, 2);
            $t->decimal('reimbursement_amount', 12, 2)->default(0);
            $t->string('payment_method');
            $t->timestamp('source_at');
        });
        Schema::create('withdrawal_requests', function (Blueprint $t): void {
            $t->string('id')->primary();
            $t->string('driver_id');
            $t->decimal('amount', 12, 2);
            $t->string('bank_name');
            $t->string('account_number');
            $t->string('account_holder_name');
            $t->string('status');
            $t->timestamp('created_at');
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('reviewed_by')->nullable();
            $t->string('review_note')->nullable();
            $t->string('payout_reference')->nullable()->unique();
        });
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin);
    }

    private function wallet(string $method = 'toyyibpay'): void
    {
        DB::table('profiles')->insert(['id' => 'driver', 'name' => 'QA Driver', 'role' => 2]);
        DB::table('earnings_ledger')->insert(['id' => 'earning', 'beneficiary_id' => 'driver', 'source_type' => 'transport', 'source_id' => 'trip-qa', 'reference_id' => 'trip-qa', 'title' => 'Campus trip', 'counterparty_name' => 'QA Passenger', 'earned_amount' => 100, 'reimbursement_amount' => 0, 'payment_method' => $method, 'source_at' => now()]);
    }

    private function withdrawal(string $id = 'qa', string $status = 'pending'): void
    {
        DB::table('withdrawal_requests')->insert(['id' => $id, 'driver_id' => 'driver', 'amount' => 25, 'bank_name' => 'QA Bank', 'account_number' => '12345678', 'account_holder_name' => 'QA Driver', 'status' => $status, 'created_at' => now()]);
    }

    public function test_pending_withdrawal_can_be_processed_once(): void
    {
        $this->wallet();
        $this->withdrawal();

        $this->post('/withdrawal-requests/qa/approve')->assertRedirect('/withdrawal-requests/qa');
        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'status' => 'approved', 'processed_at' => null]);
        $this->post('/withdrawal-requests/qa/process', ['payout_reference' => 'TRANSFER-001'])->assertRedirect('/withdrawal-requests/qa');
        $first = DB::table('withdrawal_requests')->where('id', 'qa')->first();
        $this->assertSame('processed', $first->status);
        $this->assertNotNull($first->processed_at);
        $this->travel(1)->hours();
        $this->post('/withdrawal-requests/qa/process', ['payout_reference' => 'TRANSFER-002'])->assertSessionHasErrors('withdrawal');
        $this->assertSame($first->processed_at, DB::table('withdrawal_requests')->where('id', 'qa')->value('processed_at'));
        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'payout_reference' => 'TRANSFER-001']);
    }

    public function test_pending_withdrawal_can_be_rejected(): void
    {
        $this->wallet();
        $this->withdrawal();

        $this->post('/withdrawal-requests/qa/reject', ['review_note' => 'Bank details do not match.'])->assertRedirect('/withdrawal-requests/qa');

        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'status' => 'rejected', 'processed_at' => null, 'review_note' => 'Bank details do not match.']);
    }

    public function test_terminal_withdrawals_cannot_be_rewritten(): void
    {
        $this->wallet();
        foreach (['processed', 'rejected', 'cancelled'] as $status) {
            $this->withdrawal($status, $status);
            foreach (['process', 'reject', 'approve'] as $action) {
                $this->post('/withdrawal-requests/'.$status.'/'.$action, ['payout_reference' => 'REF-'.$status, 'review_note' => 'QA reason'])->assertSessionHasErrors('withdrawal');
                $this->assertDatabaseHas('withdrawal_requests', ['id' => $status, 'status' => $status, 'processed_at' => null]);
            }
        }
    }

    public function test_cash_cannot_back_an_approved_withdrawal(): void
    {
        $this->wallet('cash');
        $this->withdrawal();

        $this->post('/withdrawal-requests/qa/approve')->assertSessionHasErrors('withdrawal');

        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'status' => 'pending', 'approved_at' => null]);
    }

    public function test_paid_transfer_requires_approval_and_a_reference(): void
    {
        $this->wallet();
        $this->withdrawal();

        $this->post('/withdrawal-requests/qa/process', ['payout_reference' => 'REF-001'])->assertSessionHasErrors('withdrawal');
        $this->post('/withdrawal-requests/qa/approve')->assertRedirect();
        $this->post('/withdrawal-requests/qa/process')->assertSessionHasErrors('payout_reference');
        $this->post('/withdrawal-requests/qa/reject')->assertSessionHasErrors('review_note');

        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'status' => 'approved', 'processed_at' => null]);
    }

    public function test_transfer_reference_cannot_be_reused(): void
    {
        $this->wallet();
        $this->withdrawal('first', 'approved');
        $this->withdrawal('second', 'approved');
        DB::table('withdrawal_requests')->where('id', 'first')->update(['status' => 'processed', 'payout_reference' => 'BANK-REF', 'processed_at' => now()]);

        $this->post('/withdrawal-requests/second/process', ['payout_reference' => ' bank-ref '])->assertSessionHasErrors('payout_reference');

        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'second', 'status' => 'approved', 'processed_at' => null]);
    }

    public function test_non_admin_cannot_approve_or_view_wallet_statement(): void
    {
        $this->wallet();
        $this->withdrawal();
        $this->actingAs(User::factory()->create());

        $this->post('/withdrawal-requests/qa/approve')->assertForbidden();
        $this->get('/driver-earnings/driver')->assertForbidden();
        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'status' => 'pending']);
    }

    public function test_statement_links_original_trip_and_review_shows_correct_totals(): void
    {
        $this->wallet();
        $this->withdrawal();
        DB::table('earnings_ledger')->insert(['id' => 'other', 'beneficiary_id' => 'other-driver', 'source_type' => 'transport', 'source_id' => 'private-trip', 'reference_id' => 'private-trip', 'title' => 'Other wallet secret', 'counterparty_name' => 'Other Customer', 'earned_amount' => 999, 'payment_method' => 'toyyibpay', 'source_at' => now()]);

        $this->get('/driver-earnings/driver')->assertOk()->assertSee('Campus trip')->assertSee('/transport-bookings/trip-qa', false)->assertDontSee('Other wallet secret');
        $this->get('/withdrawal-requests/qa')->assertOk()->assertSee('75.00')->assertSee('Approve withdrawal')->assertDontSee('Mark transfer paid');
        $this->get('/withdrawal-requests')->assertOk()->assertSee('Pending review')->assertSee('25.00');
    }
}
