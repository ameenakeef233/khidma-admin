<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SosDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Requires isolated SQLite memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        Schema::create('profiles', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
        });
        Schema::create('sos_alerts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('triggered_by');
            $t->string('reference_type');
            $t->uuid('reference_id');
            $t->double('lat')->nullable();
            $t->double('lng')->nullable();
            $t->boolean('resolved')->default(false);
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        DB::table('profiles')->insert(['id' => '10000000-0000-4000-8000-000000000001', 'name' => 'QA User']);
        DB::table('sos_alerts')->insert([
            'id' => '10000000-0000-4000-8000-000000000002',
            'triggered_by' => '10000000-0000-4000-8000-000000000001',
            'reference_type' => 'transport_booking',
            'reference_id' => '10000000-0000-4000-8000-000000000003',
            'lat' => 2.51, 'lng' => 102.863,
            'resolved' => false, 'created_at' => now(),
        ]);
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin)->withoutVite();
    }

    public function test_hosted_sos_fields_and_one_way_resolution(): void
    {
        $id = '10000000-0000-4000-8000-000000000002';
        $this->get('/sos-alerts')->assertOk()->assertSee('QA User')
            ->assertSee('2.51, 102.863')->assertSee('transport booking')
            ->assertSee('open_sos')->assertSee('/sos-alerts/'.$id);
        $this->get('/sos-alerts/'.$id)->assertOk()->assertSee('Open related booking')->assertSee('/transport-bookings/10000000-0000-4000-8000-000000000003');
        $this->post('/sos-alerts/'.$id.'/resolve', ['reason' => 'Contacted passenger and confirmed safe.'])->assertRedirect();
        $first = DB::table('sos_alerts')->where('id', $id)->value('resolved_at');
        $this->assertNotNull($first);
        $this->travel(1)->hours();
        $this->post('/sos-alerts/'.$id.'/resolve', ['reason' => 'Repeated action'])->assertSessionHasErrors('alert');
        $this->assertSame($first, DB::table('sos_alerts')->where('id', $id)->value('resolved_at'));
        $this->get('/sos-alerts')->assertOk()->assertSee('resolved');
    }
}
