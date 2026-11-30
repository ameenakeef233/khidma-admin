<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarketplaceManagementTest extends TestCase
{
    private const SELLER = '10000000-0000-4000-8000-000000000001';
    private const LISTING = '10000000-0000-4000-8000-000000000002';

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
        Schema::create('marketplace_listings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('seller_id');
            $t->string('name');
            $t->decimal('price');
            $t->string('status');
            $t->string('deal_method');
            $t->decimal('cod_fee')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('marketplace_orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('listing_id');
            $t->uuid('buyer_id')->nullable();
            $t->uuid('seller_id')->nullable();
            $t->decimal('amount')->nullable();
            $t->string('status')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->foreign('listing_id')->references('id')->on('marketplace_listings')->restrictOnDelete();
        });
        DB::table('profiles')->insert(['id' => self::SELLER, 'name' => 'QA Seller']);
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin);
        $this->withoutVite();
    }

    private function listing(string $method = 'meetup'): array
    {
        return ['seller_id' => self::SELLER, 'name' => 'QA listing', 'price' => 25,
            'status' => 'available', 'deal_method' => $method];
    }

    public function test_admin_can_create_listing_with_uuid(): void
    {
        $this->post('/marketplace-listings', $this->listing())->assertRedirect();
        $row = DB::table('marketplace_listings')->sole();
        $this->assertTrue(\Illuminate\Support\Str::isUuid($row->id));
        $this->assertSame('QA listing', $row->name);
    }

    public function test_admin_can_preserve_cod_when_editing_mobile_listing(): void
    {
        DB::table('marketplace_listings')->insert(['id' => self::LISTING] + $this->listing('cod'));
        $this->put('/marketplace-listings/'.self::LISTING, $this->listing('cod') + ['cod_fee' => 3])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('marketplace_listings', ['id' => self::LISTING, 'deal_method' => 'cod', 'cod_fee' => 3]);
    }

    public function test_protected_history_deletion_returns_actionable_error(): void
    {
        DB::table('marketplace_listings')->insert(['id' => self::LISTING, 'created_at' => now()] + $this->listing());
        DB::table('marketplace_orders')->insert(['id' => 'qa-order', 'listing_id' => self::LISTING]);
        $this->followingRedirects()->delete('/marketplace-listings/'.self::LISTING)
            ->assertOk()->assertSee('Mark it as sold instead.');
        $this->assertDatabaseHas('marketplace_listings', ['id' => self::LISTING]);
        $this->assertDatabaseHas('marketplace_orders', ['id' => 'qa-order']);
    }

    public function test_listing_without_history_can_be_deleted(): void
    {
        DB::table('marketplace_listings')->insert(['id' => self::LISTING, 'created_at' => now()] + $this->listing());
        $this->delete('/marketplace-listings/'.self::LISTING)->assertRedirect('/marketplace-listings');
        $this->assertDatabaseMissing('marketplace_listings', ['id' => self::LISTING]);
    }

    public function test_order_index_uses_hosted_buyer_listing_seller_and_amount(): void
    {
        $buyer = '10000000-0000-4000-8000-000000000003';
        DB::table('profiles')->insert(['id' => $buyer, 'name' => 'QA Buyer']);
        DB::table('marketplace_listings')->insert(['id' => self::LISTING, 'created_at' => now()] + $this->listing());
        DB::table('marketplace_orders')->insert([
            'id' => 'qa-order', 'listing_id' => self::LISTING,
            'buyer_id' => $buyer, 'seller_id' => self::SELLER,
            'amount' => 25, 'status' => 'pending', 'created_at' => now(),
        ]);

        $this->get('/marketplace-orders')->assertOk()
            ->assertSee('QA Buyer')->assertSee('QA listing')
            ->assertSee('QA Seller')->assertSee('RM 25.00');
    }
}
