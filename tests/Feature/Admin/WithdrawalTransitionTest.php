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
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Requires isolated SQLite memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        Schema::create('withdrawal_requests', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('status');
            $t->timestamp('processed_at')->nullable();
        });
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin);
    }

    public function test_pending_withdrawal_can_be_processed_once(): void
    {
        DB::table('withdrawal_requests')->insert(['id' => 'qa', 'status' => 'pending']);
        $this->post('/withdrawal-requests/qa/process')->assertRedirect('/withdrawal-requests');
        $first = DB::table('withdrawal_requests')->where('id', 'qa')->first();
        $this->assertSame('processed', $first->status);
        $this->assertNotNull($first->processed_at);
        $this->travel(1)->hours();
        $this->post('/withdrawal-requests/qa/process')->assertSessionHasErrors('withdrawal');
        $this->assertSame($first->processed_at, DB::table('withdrawal_requests')->where('id', 'qa')->value('processed_at'));
    }

    public function test_pending_withdrawal_can_be_rejected(): void
    {
        DB::table('withdrawal_requests')->insert(['id' => 'qa', 'status' => 'pending']);
        $this->post('/withdrawal-requests/qa/reject')->assertRedirect('/withdrawal-requests');
        $this->assertDatabaseHas('withdrawal_requests', ['id' => 'qa', 'status' => 'rejected', 'processed_at' => null]);
    }

    public function test_terminal_withdrawals_cannot_be_rewritten(): void
    {
        foreach (['processed', 'rejected', 'cancelled'] as $status) {
            DB::table('withdrawal_requests')->insert(['id' => $status, 'status' => $status]);
            foreach (['process', 'reject'] as $action) {
                $this->post('/withdrawal-requests/'.$status.'/'.$action)->assertSessionHasErrors('withdrawal');
                $this->assertDatabaseHas('withdrawal_requests', ['id' => $status, 'status' => $status, 'processed_at' => null]);
            }
        }
    }
}
