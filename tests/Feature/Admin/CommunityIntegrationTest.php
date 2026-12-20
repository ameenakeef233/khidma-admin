<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommunityIntegrationTest extends TestCase
{
    private User $administrator;

    private const PERSON = '00000000-0000-4000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated SQLite memory database required.');
        }
        Artisan::call('migrate', ['--force' => true]);
        $this->administrator = User::factory()->create();
        config(['admin.user_ids' => [(string) $this->administrator->id]]);
        $this->actingAs($this->administrator);
        $this->withoutVite();
    }

    private function campusSchema(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
        });
        Schema::create('campus_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reporter')->nullable();
            $table->uuid('subject_id')->nullable();
            $table->text('reason');
            $table->timestamp('created_at');
        });
        Schema::create('campus_circles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('owner_id');
        });
        DB::table('profiles')->insert(['id' => self::PERSON, 'name' => 'QA account']);
    }

    public function test_missing_campus_backend_has_a_clear_state(): void
    {
        $this->get('/community-reports')->assertOk()->assertSee('has not been deployed yet');
    }

    public function test_ordinary_admin_login_cannot_access_reports_without_authorization(): void
    {
        $this->actingAs(User::factory()->create())->get('/community-reports')->assertForbidden();
    }

    public function test_reports_are_escaped_and_link_to_the_original_uuid(): void
    {
        $this->campusSchema();
        DB::table('campus_reports')->insert([
            'id' => '00000000-0000-4000-8000-000000000002', 'reporter' => null,
            'subject_id' => self::PERSON, 'reason' => '<script>unsafe()</script>', 'created_at' => now(),
        ]);
        $this->get('/community-reports')->assertOk()->assertSee('Former account')
            ->assertSee('/users/'.self::PERSON)->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>unsafe()</script>', false);
    }

    public function test_circle_owner_cannot_be_deleted_and_records_are_preserved(): void
    {
        $this->campusSchema();
        DB::table('campus_circles')->insert(['id' => '00000000-0000-4000-8000-000000000003', 'owner_id' => self::PERSON]);
        $this->delete('/users/'.self::PERSON)->assertRedirect('/users/'.self::PERSON)->assertSessionHasErrors('circle');
        $this->assertDatabaseHas('profiles', ['id' => self::PERSON]);
        $this->assertDatabaseCount('campus_circles', 1);
    }
}
