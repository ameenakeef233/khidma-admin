<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\EnsureAdministrator;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Regression coverage for the administrator authorization boundary. */
#[Group('admin-authorization')]
class AdminAuthorizationTest extends TestCase
{
    private const PROFILE_ID = '10000000-0000-4000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();

        // Guard BEFORE any fixture DDL: never run against the shared database.
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Security fixtures require SQLite :memory:.');
        }

        Artisan::call('migrate', ['--force' => true]);
        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email');
            $table->integer('role');
            $table->boolean('is_active');
            $table->timestamp('created_at')->nullable();
        });
        DB::table('profiles')->insert([
            'id' => self::PROFILE_ID,
            'name' => 'Synthetic student',
            'email' => 'student@example.invalid',
            'role' => 1,
            'is_active' => true,
        ]);
        config(['admin.user_ids' => []]);
        $this->withoutVite();
    }

    public function test_guests_are_redirected_from_management_reads_and_writes(): void
    {
        foreach (['GET', 'PATCH', 'DELETE'] as $method) {
            $this->call($method, '/users/'.self::PROFILE_ID, ['role' => 3])
                ->assertRedirect('/login');
        }
        $this->post('/marketplace-listings', [])->assertRedirect('/login');
        $this->assertDatabaseHas('profiles', ['id' => self::PROFILE_ID, 'role' => 1]);
    }

    public function test_ordinary_account_cannot_read_management_directly(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/users')->assertForbidden();
    }

    public function test_ordinary_account_cannot_reach_create_validation(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/marketplace-listings', [])->assertForbidden();
    }

    public function test_ordinary_account_cannot_update_another_profile(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->patch('/users/'.self::PROFILE_ID, ['role' => 3, 'is_active' => 1]);
        $this->assertDatabaseHas('profiles', ['id' => self::PROFILE_ID, 'role' => 1]);
        $response->assertForbidden();
    }

    public function test_ordinary_account_cannot_delete_another_profile(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->delete('/users/'.self::PROFILE_ID);
        $this->assertDatabaseHas('profiles', ['id' => self::PROFILE_ID]);
        $response->assertForbidden();
    }

    public function test_public_registration_does_not_grant_management_access(): void
    {
        $this->post('/register', [
            'name' => 'Synthetic registrant',
            'email' => 'registrant@example.invalid',
            'password' => 'Synthetic-test-password-42!',
            'password_confirmation' => 'Synthetic-test-password-42!',
            'role' => 3,
            'is_admin' => true,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertNull(User::sole()->getAttribute('is_admin'));
        $this->get('/users')->assertForbidden();
    }

    private function managementRoutes(): array
    {
        return array_values(array_filter(
            app('router')->getRoutes()->getRoutes(),
            fn ($route) => str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\Admin\\'),
        ));
    }

    public function test_every_management_route_and_verb_denies_ordinary_accounts(): void
    {
        $ordinary = User::factory()->create();
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($ordinary);
        $routes = $this->managementRoutes();
        $this->assertGreaterThan(30, count($routes));
        foreach ($routes as $route) {
            $this->assertContains(EnsureAdministrator::class, $route->gatherMiddleware());
            $uri = '/'.preg_replace('/\{[^}]+\}/', self::PROFILE_ID, $route->uri());
            foreach ($route->methods() as $method) {
                $this->call($method, $uri, ['role' => 3])->assertForbidden();
            }
        }
        $this->assertDatabaseHas('profiles', ['id' => self::PROFILE_ID, 'role' => 1]);
    }

    public function test_every_management_route_and_verb_redirects_guests(): void
    {
        foreach ($this->managementRoutes() as $route) {
            $uri = '/'.preg_replace('/\{[^}]+\}/', self::PROFILE_ID, $route->uri());
            foreach ($route->methods() as $method) {
                $this->call($method, $uri)->assertRedirect('/login');
            }
        }
    }

    public function test_verified_existing_admin_can_login_read_update_delete_and_logout(): void
    {
        // ID 1 is the verified existing account in local configuration; all
        // identity data here are synthetic and created in SQLite memory only.
        $admin = User::factory()->create(['id' => 1, 'email' => 'admin@example.invalid']);
        config(['admin.user_ids' => ['1']]);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->get('/users')->assertOk();
        $this->get('/users/'.self::PROFILE_ID)->assertOk();
        $this->get('/marketplace-listings/create')->assertOk();
        $this->postJson('/marketplace-listings', [])->assertUnprocessable();
        $this->patch('/users/'.self::PROFILE_ID, ['role' => 2, 'is_active' => 1])
            ->assertRedirect('/users/'.self::PROFILE_ID);
        $this->assertDatabaseHas('profiles', ['id' => self::PROFILE_ID, 'role' => 2]);
        $this->delete('/users/'.self::PROFILE_ID)->assertRedirect('/users');
        $this->assertDatabaseMissing('profiles', ['id' => self::PROFILE_ID]);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_admin_can_load_the_real_dashboard(): void
    {
        foreach (['transport_bookings', 'carpool_rides', 'delivery_requests',
            'marketplace_listings', 'driver_applications', 'sos_alerts', 'withdrawal_requests'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('status')->nullable();
                $table->boolean('resolved')->default(false);
            });
        }
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_revocation_blocks_an_already_authenticated_admin(): void
    {
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin)->get('/users')->assertOk();
        config(['admin.user_ids' => []]);
        $this->get('/users')->assertForbidden();
        $this->get('/profile')->assertOk();
        $this->post('/logout')->assertRedirect('/');
    }

    public function test_registration_cannot_override_existing_admin_allowlist(): void
    {
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->post('/register', [
            'name' => 'Unapproved registrant', 'email' => 'other@example.invalid',
            'password' => 'Synthetic-password-42!', 'password_confirmation' => 'Synthetic-password-42!',
            'id' => $admin->id, 'is_admin' => true, 'role' => 3,
            'user_ids' => ['2'], 'KHIDMA_ADMIN_USER_IDS' => '2',
        ])->assertRedirect('/dashboard');
        $this->assertNotEquals($admin->id, auth()->id());
        $this->get('/users')->assertForbidden();
        $this->assertSame([(string) $admin->id], config('admin.user_ids'));
    }

    public function test_profile_role_and_editable_email_do_not_grant_admin_access(): void
    {
        $admin = User::factory()->create(['email' => 'former-admin@example.invalid']);
        $ordinary = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $admin->update(['email' => 'new-admin@example.invalid']);
        DB::table('profiles')->where('id', self::PROFILE_ID)->update(['role' => 3]);
        $this->actingAs($ordinary)->patch('/profile', [
            'name' => 'Admin', 'email' => 'former-admin@example.invalid',
            'id' => $admin->id, 'role' => 3, 'is_admin' => true,
        ])->assertRedirect('/profile');
        $this->assertAuthenticatedAs($ordinary);
        $this->get('/users')->assertForbidden();
        $this->actingAs($admin)->get('/users')->assertOk();
    }

    public function test_malformed_allowlist_denies_access(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([null, '1', ['*'], [true], ['01'], []] as $invalid) {
            config(['admin.user_ids' => $invalid]);
            $this->get('/users')->assertForbidden();
        }
    }
}
