<?php

namespace Tests\Feature\Admin;

use App\Models\MarketplaceListing;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
            $t->string('condition')->nullable();
            $t->string('pickup_name')->nullable();
            $t->double('pickup_lat')->nullable();
            $t->double('pickup_lng')->nullable();
            $t->string('fulfillment_method')->nullable();
            $t->string('location')->nullable();
            $t->boolean('radar_location_public')->default(false);
            $t->text('image_urls')->nullable();
            $t->text('image_url')->nullable();
            $t->text('description')->nullable();
            $t->string('category')->nullable();
            $t->text('meetup_info')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('marketplace_orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('listing_id');
            $t->uuid('buyer_id')->nullable();
            $t->uuid('seller_id')->nullable();
            $t->decimal('amount')->nullable();
            $t->decimal('shipping_fee')->nullable();
            $t->uuid('delivery_request_id')->nullable();
            $t->string('deal_method')->nullable();
            $t->string('fulfillment_method')->nullable();
            $t->string('status')->nullable();
            $t->string('payment_status')->default('unpaid');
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
            'status' => 'available', 'deal_method' => $method, 'condition' => 'like_new', 'pickup_name' => 'Campus library', 'pickup_lat' => 2.22, 'pickup_lng' => 102.45];
    }

    public function test_admin_can_create_listing_with_uuid(): void
    {
        $this->post('/marketplace-listings', $this->listing())->assertRedirect();
        $row = DB::table('marketplace_listings')->sole();
        $this->assertTrue(Str::isUuid($row->id));
        $this->assertSame('QA listing', $row->name);
    }

    public function test_delivery_listing_defers_runner_choice_until_after_payment(): void
    {
        $this->post('/marketplace-listings', $this->listing('delivery'))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('marketplace_listings', ['deal_method' => 'delivery', 'fulfillment_method' => null]);
        $this->get('/marketplace-listings/create')->assertOk()
            ->assertSee('After payment, the seller chooses KHIDMA delivery')
            ->assertDontSee('Who handles delivery?');
    }

    public function test_admin_order_displays_item_delivery_and_total_separately(): void
    {
        DB::table('marketplace_listings')->insert(['id' => self::LISTING, 'created_at' => now()] + $this->listing('delivery'));
        DB::table('marketplace_orders')->insert([
            'id' => 'paid-order', 'listing_id' => self::LISTING, 'buyer_id' => self::SELLER,
            'seller_id' => self::SELLER, 'amount' => 25, 'shipping_fee' => 3,
            'deal_method' => 'delivery', 'payment_status' => 'paid', 'status' => 'pending', 'created_at' => now(),
        ]);

        $this->get('/marketplace-orders/paid-order')->assertOk()
            ->assertSee('Item price')->assertSee('Delivery fee')->assertSee('Total paid')
            ->assertSee('RM 25.00')->assertSee('RM 3.00')->assertSee('RM 28.00')
            ->assertSee('Waiting for seller');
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
            'amount' => 25, 'deal_method' => 'meetup', 'status' => 'pending', 'created_at' => now(),
        ]);

        $this->get('/marketplace-orders')->assertOk()
            ->assertSee('QA Buyer')->assertSee('QA listing')
            ->assertSee('QA Seller')->assertSee('RM 25.00');
    }

    public function test_new_listing_requires_condition_and_geocoded_location(): void
    {
        $payload = $this->listing('delivery');
        unset($payload['condition'],$payload['pickup_lat']);

        $this->postJson('/marketplace-listings', $payload)->assertUnprocessable()
            ->assertJsonValidationErrors(['condition', 'pickup_lat']);
        $this->assertDatabaseCount('marketplace_listings', 0);
    }

    public function test_multiple_photos_and_seller_delivery_round_trip_to_the_mobile_listing(): void
    {
        $payload = $this->listing('delivery') + ['fulfillment_method' => 'seller', 'image_urls' => "https://example.invalid/first.jpg\nhttps://example.invalid/second.jpg", 'radar_location_public' => 1];

        $this->post('/marketplace-listings', $payload)->assertSessionHasNoErrors()->assertRedirect();

        $listing = MarketplaceListing::sole();
        $this->assertSame(['https://example.invalid/first.jpg', 'https://example.invalid/second.jpg'], $listing->photoUrls());
        $this->assertDatabaseHas('marketplace_listings', ['condition' => 'like_new', 'deal_method' => 'delivery', 'fulfillment_method' => 'seller', 'pickup_name' => 'Campus library', 'image_url' => 'https://example.invalid/first.jpg']);
        $this->get('/marketplace-listings/'.$listing->id.'/edit')->assertOk()->assertSee('https://example.invalid/second.jpg')->assertSee('After payment, the seller chooses KHIDMA delivery');
    }

    public function test_invalid_form_preserves_photo_draft_without_rendering_an_array_error(): void
    {
        $payload = $this->listing();
        unset($payload['condition']);
        $payload['image_urls'] = 'https://example.invalid/photo.jpg';

        $this->from('/marketplace-listings/create')->followingRedirects()->post('/marketplace-listings', $payload)
            ->assertOk()->assertSee('https://example.invalid/photo.jpg')->assertSee('condition field is required');
    }

    public function test_purchase_history_locks_agreed_price_and_prevents_relisting_paid_item(): void
    {
        DB::table('marketplace_listings')->insert(['id' => self::LISTING, 'created_at' => now()] + $this->listing());
        DB::table('marketplace_orders')->insert(['id' => 'order', 'listing_id' => self::LISTING, 'status' => 'completed', 'payment_status' => 'paid']);

        $payload = $this->listing();
        $payload['price'] = 40;
        $this->put('/marketplace-listings/'.self::LISTING, $payload)->assertSessionHasErrors('listing');
        $this->assertDatabaseHas('marketplace_listings', ['id' => self::LISTING, 'price' => 25]);
        $this->put('/marketplace-listings/'.self::LISTING, $this->listing())->assertSessionHasErrors('status');
        $this->assertDatabaseCount('admin_activity', 0);
    }
}
