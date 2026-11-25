<?php
namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class TransportDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Requires isolated SQLite memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        Schema::create('profiles', function (Blueprint $t) { $t->string('id')->primary(); $t->string('name'); });
        DB::table('profiles')->insert([['id'=>'driver','name'=>'QA Driver'],['id'=>'rider','name'=>'QA Passenger']]);
        foreach (['carpool_rides','transport_bookings'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->string('id')->primary(); $t->string('driver_id')->nullable(); $t->string('rider_id')->nullable();
                $t->string('pickup_name'); $t->string('destination_name'); $t->decimal('price_per_seat')->nullable();
                $t->integer('total_seats')->nullable(); $t->integer('seats_remaining')->nullable();
                $t->string('status'); $t->string('payment_status')->nullable(); $t->decimal('fare')->nullable();
                $t->timestamp('created_at');
            });
        }
        Schema::create('carpool_bookings', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('ride_id'); $t->string('rider_id');
            $t->integer('seats_requested'); $t->string('status'); $t->string('payment_status');
            $t->timestamp('created_at');
        });
        $admin=User::factory()->create(); config(['admin.user_ids'=>[(string)$admin->id]]);
        $this->actingAs($admin); $this->withoutVite();
    }
    public function test_carpool_list_uses_mobile_schema_fields(): void
    {
        DB::table('carpool_rides')->insert(['id'=>'ride','driver_id'=>'driver','pickup_name'=>'QA Campus','destination_name'=>'QA Station','price_per_seat'=>7.25,'total_seats'=>3,'seats_remaining'=>2,'status'=>'open','created_at'=>now()]);
        $this->get('/carpool-rides')->assertOk()->assertSee('QA Driver')->assertSee('QA Station')->assertSee('7.25')->assertSee('2 / 3');
        $this->get('/carpool-rides/ride')->assertOk()->assertSee('QA Campus')->assertSee('QA Station');
    }
    public function test_transport_list_uses_mobile_schema_and_profile_relations(): void
    {
        DB::table('transport_bookings')->insert(['id'=>'booking','driver_id'=>'driver','rider_id'=>'rider','pickup_name'=>'QA Campus','destination_name'=>'QA Station','fare'=>18.95,'payment_status'=>'unpaid','status'=>'completed','created_at'=>now()]);
        $this->get('/transport-bookings')->assertOk()->assertSee('QA Passenger')->assertSee('QA Driver')->assertSee('QA Campus')->assertSee('QA Station')->assertSee('completed');
        $this->get('/transport-bookings/booking')->assertOk()->assertSee('18.95')->assertSee('unpaid');
    }
    public function test_carpool_passenger_journey_and_payment_are_displayed_independently(): void
    {
        DB::table('carpool_rides')->insert(['id'=>'ride','driver_id'=>'driver','pickup_name'=>'QA Campus','destination_name'=>'QA Station','price_per_seat'=>7.25,'total_seats'=>3,'seats_remaining'=>2,'status'=>'in_progress','created_at'=>now()]);
        DB::table('carpool_bookings')->insert(['id'=>'passenger-booking','ride_id'=>'ride','rider_id'=>'rider','seats_requested'=>1,'status'=>'accepted','payment_status'=>'unpaid','created_at'=>now()]);
        $this->get('/carpool-rides/ride')->assertOk()->assertSee('QA Passenger')->assertSee('passenger-booking')->assertSee('accepted')->assertSee('in progress')->assertSee('unpaid');
        DB::table('carpool_rides')->where('id','ride')->update(['status'=>'completed']);
        DB::table('carpool_bookings')->where('id','passenger-booking')->update(['status'=>'completed']);
        $this->get('/carpool-rides/ride')->assertOk()->assertSee('completed')->assertSee('unpaid')->assertDontSee('in progress');
        $this->assertDatabaseHas('carpool_bookings', ['id'=>'passenger-booking','payment_status'=>'unpaid']);
    }
}
