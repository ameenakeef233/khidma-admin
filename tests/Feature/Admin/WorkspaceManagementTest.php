<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkspaceManagementTest extends TestCase
{
    private const STUDENT = '10000000-0000-4000-8000-000000000001';

    private const DRIVER = '10000000-0000-4000-8000-000000000002';

    private const OTHER = '10000000-0000-4000-8000-000000000003';

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Requires isolated SQLite memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        Schema::create('profiles', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('email');
            $t->integer('role');
            $t->boolean('is_active')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        foreach (['transport_bookings', 'delivery_requests'] as $table) {
            Schema::create($table, function (Blueprint $t): void {
                $t->uuid('id')->primary();
                $t->uuid('rider_id');
                $t->uuid('driver_id')->nullable();
                $t->string('pickup_name');
                $t->string('destination_name');
                $t->double('pickup_lat')->default(2.22);
                $t->double('pickup_lng')->default(102.45);
                $t->double('destination_lat')->default(2.25);
                $t->double('destination_lng')->default(102.48);
                $t->decimal('fare');
                $t->string('status');
                $t->string('payment_status')->default('unpaid');
                $t->string('payment_method')->nullable();
                $t->string('pickup_phase')->default('assigned');
                $t->decimal('item_cost')->nullable();
                $t->string('category')->nullable();
                $t->string('instructions')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('carpool_rides', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('driver_id');
            $t->string('pickup_name');
            $t->string('destination_name');
            $t->string('status');
            $t->integer('total_seats');
            $t->integer('seats_remaining');
            $t->decimal('price_per_seat');
            $t->timestamp('created_at');
        });
        Schema::create('carpool_bookings', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('ride_id');
            $t->uuid('rider_id');
            $t->string('status');
            $t->string('payment_status');
            $t->integer('seats_requested');
            $t->timestamp('created_at');
        });
        Schema::create('driver_applications', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('user_id');
            $t->string('vehicle_model');
            $t->string('plate_number');
            $t->string('status');
            $t->timestamp('created_at');
        });
        Schema::create('marketplace_orders', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('buyer_id')->nullable();
            $t->uuid('seller_id')->nullable();
            $t->uuid('listing_id')->nullable();
            $t->uuid('delivery_request_id')->nullable();
            $t->string('status');
            $t->string('payment_status');
            $t->string('deal_method')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('notifications', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('user_id');
            $t->string('type');
            $t->string('title');
            $t->text('body');
            $t->string('reference_type');
            $t->uuid('reference_id');
            $t->boolean('is_read');
            $t->timestamp('created_at');
        });
        Schema::create('campus_reports', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('reporter')->nullable();
            $t->uuid('subject_id')->nullable();
            $t->text('reason');
            $t->timestamp('created_at');
        });
        $admin = User::factory()->create();
        config(['admin.user_ids' => [(string) $admin->id]]);
        $this->actingAs($admin);
        $this->withoutVite();
    }

    private function people(): void
    {
        DB::table('profiles')->insert([
            ['id' => self::STUDENT, 'name' => 'Aina', 'email' => 'aina@example.invalid', 'role' => 1],
            ['id' => self::DRIVER, 'name' => 'Akif', 'email' => 'akif@example.invalid', 'role' => 2],
            ['id' => self::OTHER, 'name' => 'Different account', 'email' => 'other@example.invalid', 'role' => 1],
        ]);
    }

    private function trip(string $table = 'transport_bookings', string $id = 'trip', array $extra = []): void
    {
        DB::table($table)->insert($extra + ['id' => $id, 'rider_id' => self::STUDENT, 'driver_id' => self::DRIVER, 'pickup_name' => 'Library', 'destination_name' => 'Main gate', 'fare' => 12.50, 'status' => 'accepted', 'payment_status' => 'unpaid', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_delivery_displays_actual_mobile_columns_and_profiles(): void
    {
        $this->people();
        $this->trip('delivery_requests', 'delivery', ['category' => 'parcel']);

        $this->get('/delivery-requests')->assertOk()->assertSee('Aina')->assertSee('Akif')->assertSee('Library')->assertSee('Main gate')->assertSee('12.50');
    }

    public function test_search_status_and_person_filters_combine_and_survive_pagination(): void
    {
        $this->people();
        for ($i = 0; $i < 23; $i++) {
            $this->trip(id: 'match-'.$i);
        }
        $this->trip(id: 'paid', extra: ['payment_status' => 'paid']);
        $this->trip(id: 'other', extra: ['rider_id' => self::OTHER, 'driver_id' => null]);

        $response = $this->get('/transport-bookings?search=Library&status=accepted&payment_status=unpaid&person='.self::STUDENT);
        $response->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 23 && $records->count() === 20)
            ->assertSee('search=Library', false)->assertSee('payment_status=unpaid', false)->assertDontSee('/transport-bookings/paid', false);
    }

    public function test_only_end_date_filter_is_valid_and_filters_by_database_date(): void
    {
        $this->people();
        $this->trip(extra: ['created_at' => '2026-12-01 10:00:00']);

        $this->get('/transport-bookings?to=2026-11-30')->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 0);
    }

    public function test_cancelling_unpaid_trip_keeps_it_in_activity_and_notifies_both_people_once(): void
    {
        $this->people();
        $this->trip();

        $this->post('/transport-bookings/trip/cancel', ['expected_status' => 'accepted', 'reason' => 'Passenger requested cancellation.'])->assertRedirect('/transport-bookings/trip');

        $this->assertDatabaseHas('transport_bookings', ['id' => 'trip', 'status' => 'cancelled', 'payment_status' => 'unpaid']);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('admin_activity', ['module' => 'transport-bookings', 'record_id' => 'trip', 'action' => 'cancelled']);
        $this->post('/transport-bookings/trip/cancel', ['expected_status' => 'accepted', 'reason' => 'Repeated'])->assertSessionHasErrors('record');
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseCount('admin_activity', 1);
    }

    public function test_paid_started_and_stale_trips_cannot_be_cancelled(): void
    {
        $this->people();
        $this->trip(extra: ['payment_status' => 'paid']);

        $this->post('/transport-bookings/trip/cancel', ['expected_status' => 'accepted', 'reason' => 'Review'])->assertSessionHasErrors('record');
        $this->assertDatabaseHas('transport_bookings', ['id' => 'trip', 'status' => 'accepted', 'payment_status' => 'paid']);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('admin_activity', 0);
        DB::table('transport_bookings')->where('id', 'trip')->update(['payment_status' => 'unpaid', 'pickup_phase' => 'picked_up']);
        $this->post('/transport-bookings/trip/cancel', ['expected_status' => 'accepted', 'reason' => 'Review'])->assertSessionHasErrors('record');
        DB::table('transport_bookings')->where('id', 'trip')->update(['pickup_phase' => 'assigned', 'status' => 'in_progress']);
        $this->post('/transport-bookings/trip/cancel', ['expected_status' => 'accepted', 'reason' => 'Review'])->assertSessionHasErrors('record');
        $this->assertDatabaseHas('transport_bookings', ['id' => 'trip', 'status' => 'in_progress']);
    }

    public function test_legacy_delete_endpoint_cannot_erase_trip_history(): void
    {
        $this->people();
        $this->trip();

        $this->delete('/transport-bookings/trip')->assertRedirect('/transport-bookings/trip')->assertSessionHasErrors('record');
        $this->assertDatabaseHas('transport_bookings', ['id' => 'trip', 'status' => 'accepted']);
    }

    public function test_carpool_cancel_restores_seats_and_cancels_only_active_passenger_bookings(): void
    {
        $this->people();
        DB::table('carpool_rides')->insert(['id' => 'ride', 'driver_id' => self::DRIVER, 'pickup_name' => 'Library', 'destination_name' => 'Gate', 'total_seats' => 3, 'seats_remaining' => 2, 'price_per_seat' => 4, 'status' => 'open', 'created_at' => now()]);
        DB::table('carpool_bookings')->insert(['id' => 'seat', 'ride_id' => 'ride', 'rider_id' => self::STUDENT, 'seats_requested' => 1, 'status' => 'accepted', 'payment_status' => 'unpaid', 'created_at' => now()]);

        $this->post('/carpool-rides/ride/cancel', ['expected_status' => 'open', 'reason' => 'Driver cannot run this trip.'])->assertRedirect('/carpool-rides/ride');

        $this->assertDatabaseHas('carpool_rides', ['id' => 'ride', 'status' => 'cancelled', 'seats_remaining' => 3]);
        $this->assertDatabaseHas('carpool_bookings', ['id' => 'seat', 'status' => 'cancelled', 'payment_status' => 'unpaid']);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_paid_carpool_seat_blocks_cancellation_without_partial_changes(): void
    {
        $this->people();
        DB::table('carpool_rides')->insert(['id' => 'ride', 'driver_id' => self::DRIVER, 'pickup_name' => 'Library', 'destination_name' => 'Gate', 'total_seats' => 3, 'seats_remaining' => 2, 'price_per_seat' => 4, 'status' => 'open', 'created_at' => now()]);
        DB::table('carpool_bookings')->insert(['id' => 'seat', 'ride_id' => 'ride', 'rider_id' => self::STUDENT, 'seats_requested' => 1, 'status' => 'accepted', 'payment_status' => 'paid', 'created_at' => now()]);

        $this->post('/carpool-rides/ride/cancel', ['expected_status' => 'open', 'reason' => 'Review'])->assertSessionHasErrors('record');
        $this->assertDatabaseHas('carpool_rides', ['id' => 'ride', 'status' => 'open', 'seats_remaining' => 2]);
        $this->assertDatabaseCount('admin_activity', 0);
    }

    public function test_linked_delivery_and_order_cancel_together(): void
    {
        $this->people();
        $this->trip('delivery_requests', 'delivery');
        DB::table('marketplace_orders')->insert(['id' => 'order', 'buyer_id' => self::STUDENT, 'seller_id' => self::OTHER, 'delivery_request_id' => 'delivery', 'status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now()]);

        $this->post('/delivery-requests/delivery/cancel', ['expected_status' => 'accepted', 'reason' => 'Buyer requested cancellation.'])->assertRedirect('/delivery-requests/delivery');
        $this->assertDatabaseHas('marketplace_orders', ['id' => 'order', 'status' => 'cancelled']);
        $this->assertDatabaseHas('delivery_requests', ['id' => 'delivery', 'status' => 'cancelled']);
        $this->assertDatabaseHas('notifications', ['user_id' => self::OTHER, 'reference_type' => 'marketplace_order', 'reference_id' => 'order']);
        $this->assertDatabaseHas('notifications', ['user_id' => self::DRIVER, 'reference_type' => 'delivery_request', 'reference_id' => 'delivery']);
    }

    public function test_order_cancellation_notifies_runner_about_delivery_instead_of_private_buyer_order(): void
    {
        $this->people();
        $this->trip('delivery_requests', 'delivery');
        DB::table('marketplace_orders')->insert(['id' => 'order', 'buyer_id' => self::STUDENT, 'seller_id' => self::OTHER, 'delivery_request_id' => 'delivery', 'status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now()]);

        $this->post('/marketplace-orders/order/cancel', ['expected_status' => 'pending', 'reason' => 'Customer no longer needs delivery.'])->assertRedirect('/marketplace-orders/order');

        $this->assertDatabaseHas('delivery_requests', ['id' => 'delivery', 'status' => 'cancelled']);
        $this->assertDatabaseHas('marketplace_orders', ['id' => 'order', 'status' => 'cancelled']);
        $this->assertDatabaseHas('notifications', ['user_id' => self::DRIVER, 'reference_type' => 'delivery_request', 'reference_id' => 'delivery']);
        $this->assertDatabaseMissing('notifications', ['user_id' => self::DRIVER, 'reference_type' => 'marketplace_order']);
    }

    public function test_driver_approval_updates_the_mobile_role_atomically_and_repeated_review_is_rejected(): void
    {
        $this->people();
        DB::table('driver_applications')->insert(['id' => 'application', 'user_id' => self::STUDENT, 'vehicle_model' => 'Hatchback', 'plate_number' => 'QA123', 'status' => 'pending', 'created_at' => now()]);

        $this->post('/driver-applications/application/approve')->assertRedirect('/driver-applications/application');

        $this->assertDatabaseHas('profiles', ['id' => self::STUDENT, 'role' => 2, 'is_active' => false]);
        $this->assertDatabaseHas('driver_applications', ['id' => 'application', 'status' => 'approved']);
        $this->assertDatabaseCount('notifications', 1);
        $this->post('/driver-applications/application/reject', ['reason' => 'Repeated'])->assertSessionHasErrors('application');
        $this->assertDatabaseHas('driver_applications', ['id' => 'application', 'status' => 'approved']);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_community_review_keeps_the_report_and_does_not_change_account_permissions(): void
    {
        $this->people();
        DB::table('campus_reports')->insert(['id' => 'report', 'reporter' => self::STUDENT, 'subject_id' => self::OTHER, 'reason' => 'Please review', 'created_at' => now()]);

        $this->post('/community-reports/report/review', ['status' => 'resolved', 'resolution_note' => 'Reviewed and contacted the people involved.'])->assertRedirect('/community-reports');
        $this->assertDatabaseHas('admin_report_reviews', ['report_id' => 'report', 'status' => 'resolved']);
        $this->assertDatabaseHas('profiles', ['id' => self::OTHER, 'role' => 1]);
        $this->get('/community-reports?status=resolved')->assertOk()->assertSee('Reviewed and contacted');
    }

    public function test_profile_edit_route_works_and_retained_activity_prevents_profile_deletion(): void
    {
        $this->people();
        $this->trip();

        $this->get('/users/'.self::STUDENT.'/edit')->assertRedirect('/users/'.self::STUDENT);
        $this->delete('/users/'.self::STUDENT)->assertSessionHasErrors('profile');
        $this->assertDatabaseHas('profiles', ['id' => self::STUDENT]);
        $this->assertDatabaseHas('transport_bookings', ['id' => 'trip']);
    }

    public function test_admin_cannot_fake_online_driver_presence_or_change_email(): void
    {
        $this->people();

        $this->put('/users/'.self::DRIVER, ['role' => 2, 'is_active' => true, 'email' => 'forged@example.invalid'])->assertRedirect();
        $this->assertDatabaseHas('profiles', ['id' => self::DRIVER, 'is_active' => false, 'email' => 'akif@example.invalid']);
    }

    public function test_cancelling_order_preserves_a_delivery_where_runner_already_bought_items(): void
    {
        $this->people();
        $this->trip('delivery_requests', 'delivery', ['status' => 'purchased', 'item_cost' => 20]);
        DB::table('marketplace_orders')->insert(['id' => 'order', 'buyer_id' => self::STUDENT, 'seller_id' => self::OTHER, 'delivery_request_id' => 'delivery', 'status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now()]);

        $this->post('/marketplace-orders/order/cancel', ['expected_status' => 'pending', 'reason' => 'Changed mind'])->assertSessionHasErrors('record');
        $this->assertDatabaseHas('marketplace_orders', ['id' => 'order', 'status' => 'pending']);
        $this->assertDatabaseHas('delivery_requests', ['id' => 'delivery', 'status' => 'purchased', 'item_cost' => 20]);
        $this->assertDatabaseCount('admin_activity', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_database_refresh_uses_current_shared_records_without_caching_and_keeps_search(): void
    {
        $this->people();
        $this->trip();
        $this->get('/transport-bookings?status=accepted')->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1)->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        DB::table('transport_bookings')->where('id', 'trip')->update(['status' => 'completed']);

        $this->get('/transport-bookings?status=accepted')->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 0);
    }

    public function test_dashboard_counts_current_services_and_verified_financial_totals(): void
    {
        $this->people();
        $this->trip();
        $this->trip(id: 'finished', extra: ['status' => 'completed']);
        $this->trip('delivery_requests', 'delivery');
        DB::table('profiles')->where('id', self::DRIVER)->update(['is_active' => true]);
        Schema::create('sos_alerts', function (Blueprint $t): void {
            $t->string('id');
            $t->boolean('resolved');
        });
        DB::table('sos_alerts')->insert([['id' => 'open', 'resolved' => false], ['id' => 'done', 'resolved' => true]]);
        Schema::create('marketplace_listings', function (Blueprint $t): void {
            $t->string('id');
            $t->string('status');
        });
        DB::table('marketplace_listings')->insert([['id' => 'available', 'status' => 'available'], ['id' => 'sold', 'status' => 'sold']]);
        DB::table('driver_applications')->insert(['id' => 'application', 'user_id' => self::OTHER, 'vehicle_model' => 'Hatchback', 'plate_number' => 'QA123', 'status' => 'pending', 'created_at' => now()]);
        Schema::create('withdrawal_requests', function (Blueprint $t): void {
            $t->string('id');
            $t->string('driver_id');
            $t->decimal('amount');
            $t->string('status');
            $t->string('bank_name');
            $t->string('account_number');
            $t->timestamp('created_at');
        });
        foreach (['pending' => 15, 'approved' => 25, 'processed' => 30] as $status => $amount) {
            DB::table('withdrawal_requests')->insert(['id' => $status, 'driver_id' => self::DRIVER, 'amount' => $amount, 'status' => $status, 'bank_name' => 'Example Bank', 'account_number' => '12345678', 'created_at' => now()]);
        }
        Schema::create('earnings_ledger', function (Blueprint $t): void {
            $t->decimal('earned_amount');
        });
        DB::table('earnings_ledger')->insert(['earned_amount' => 200]);
        DB::table('campus_reports')->insert(['id' => 'report', 'reporter' => self::STUDENT, 'subject_id' => self::OTHER, 'reason' => 'Please review this interaction.', 'created_at' => now()]);

        $response = $this->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($stats) => $stats['users'] === 3 && $stats['drivers'] === 1 && $stats['available_drivers'] === 1
            && $stats['rides'] === 1 && $stats['delivery'] === 1 && $stats['listings'] === 1
            && $stats['sos'] === 1 && $stats['applications'] === 1 && $stats['withdrawals'] === 1
            && (float) $stats['verified_earnings'] === 200.0 && (float) $stats['awaiting_transfer'] === 25.0 && (float) $stats['paid_out'] === 30.0);
        $this->capture('dashboard', $response->getContent());
        foreach (['delivery-requests' => 'deliveries', 'delivery-requests/delivery' => 'delivery-detail', 'marketplace-listings/create' => 'listing-form', 'users' => 'people', 'community-reports' => 'reports', 'withdrawal-requests' => 'withdrawals'] as $path => $name) {
            if ($name === 'listing-form') {
                continue;
            }
            $page = $this->get('/'.$path)->assertOk();
            $this->capture($name, $page->getContent());
        }
    }

    private function capture(string $name, string $html): void
    {
        $directory = getenv('KHIDMA_ADMIN_PREVIEW_DIR');
        if (! $directory) {
            return;
        }
        if (! is_dir($directory.'/assets')) {
            mkdir($directory.'/assets', 0700, true);
        }
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        copy(public_path('build/'.$manifest['resources/css/app.css']['file']), $directory.'/assets/app.css');
        copy(public_path('build/'.$manifest['resources/js/app.js']['file']), $directory.'/assets/app.js');
        $html = str_replace('</head>', '<link rel="stylesheet" href="assets/app.css"><script type="module" src="assets/app.js"></script></head>', $html);
        $html = str_replace('Campus operations <small', 'Campus operations · Preview <small', $html);
        file_put_contents($directory.'/'.$name.'.html', $html);
    }

    public function test_marketplace_purchase_list_excludes_chat_enquiries_unless_requested(): void
    {
        $this->people();
        Schema::create('marketplace_listings', function (Blueprint $t): void {
            $t->string('id')->primary();
            $t->string('name');
        });
        DB::table('marketplace_listings')->insert(['id' => 'item', 'name' => 'Book']);
        foreach (['purchase' => 'delivery', 'enquiry' => null] as $id => $method) {
            DB::table('marketplace_orders')->insert(['id' => $id, 'listing_id' => 'item', 'buyer_id' => self::STUDENT, 'seller_id' => self::OTHER, 'status' => 'pending', 'payment_status' => 'unpaid', 'deal_method' => $method, 'created_at' => now()]);
        }

        $this->get('/marketplace-orders')->assertOk()->assertViewHas('records', fn ($rows) => $rows->pluck('id')->all() === ['purchase']);
        $this->get('/marketplace-orders?order_type=chat')->assertOk()->assertViewHas('records', fn ($rows) => $rows->pluck('id')->all() === ['enquiry']);
    }
}
