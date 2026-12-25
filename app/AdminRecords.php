<?php

namespace App;

use App\Models\CarpoolRide;
use App\Models\DeliveryRequest;
use App\Models\DriverApplication;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOrder;
use App\Models\SosAlert;
use App\Models\TransportBooking;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminRecords
{
    public const MODULES = [
        'transport-bookings' => ['title' => 'Private ride bookings', 'model' => TransportBooking::class, 'relations' => ['rider', 'driver'], 'statuses' => ['finding_driver', 'accepted', 'in_progress', 'completed', 'cancelled'], 'search' => ['pickup_name', 'destination_name'], 'columns' => ['rider_name' => 'Passenger', 'driver_name' => 'Driver', 'pickup_name' => 'Pickup', 'destination_name' => 'Destination', 'fare' => 'Fare', 'status' => 'Journey', 'payment_status' => 'Payment']],
        'carpool-rides' => ['title' => 'Carpool rides', 'model' => CarpoolRide::class, 'relations' => ['driver'], 'statuses' => ['open', 'full', 'in_progress', 'completed', 'cancelled'], 'search' => ['pickup_name', 'destination_name', 'notes'], 'columns' => ['driver_name' => 'Driver', 'pickup_name' => 'Pickup', 'destination_name' => 'Destination', 'departure_at' => 'Departure', 'price_per_seat' => 'Per seat', 'seats_available' => 'Seats available', 'status' => 'Journey']],
        'delivery-requests' => ['title' => 'Delivery requests', 'model' => DeliveryRequest::class, 'relations' => ['rider', 'driver'], 'statuses' => ['finding_driver', 'accepted', 'awaiting_approval', 'purchased', 'in_progress', 'completed', 'cancelled'], 'search' => ['pickup_name', 'destination_name', 'instructions', 'category'], 'columns' => ['rider_name' => 'Customer', 'driver_name' => 'Runner', 'pickup_name' => 'Pickup', 'destination_name' => 'Destination', 'fare' => 'Service fee', 'status' => 'Delivery', 'payment_status' => 'Payment']],
        'marketplace-listings' => ['title' => 'Marketplace listings', 'model' => MarketplaceListing::class, 'relations' => ['user'], 'statuses' => ['available', 'sold'], 'search' => ['name', 'description', 'location', 'category'], 'columns' => ['name' => 'Item', 'seller_name' => 'Seller', 'price' => 'Price', 'condition' => 'Condition', 'deal_method' => 'Handover', 'status' => 'Status']],
        'marketplace-orders' => ['title' => 'Marketplace orders', 'model' => MarketplaceOrder::class, 'relations' => ['buyer', 'seller', 'item', 'delivery'], 'statuses' => ['pending', 'completed', 'cancelled'], 'search' => ['deal_method'], 'columns' => ['item_name' => 'Item', 'order_kind' => 'Type', 'buyer_name' => 'Buyer', 'seller_name' => 'Seller', 'amount' => 'Item price', 'shipping_charge' => 'Delivery fee', 'order_total' => 'Total paid', 'shipping_status' => 'Delivery arrangement', 'status' => 'Order', 'payment_status' => 'Payment']],
        'driver-applications' => ['title' => 'Driver applications', 'model' => DriverApplication::class, 'relations' => ['profile'], 'statuses' => ['pending', 'approved', 'rejected'], 'search' => ['vehicle_model', 'plate_number', 'phone_number'], 'columns' => ['profile_name' => 'Applicant', 'vehicle_model' => 'Vehicle', 'plate_number' => 'Plate number', 'created_at' => 'Submitted', 'status' => 'Review']],
        'sos-alerts' => ['title' => 'SOS alerts', 'model' => SosAlert::class, 'relations' => ['user'], 'statuses' => ['open', 'resolved'], 'search' => ['reference_type'], 'columns' => ['profile_name' => 'Reported by', 'reference_type' => 'Service', 'location' => 'Location', 'created_at' => 'Reported', 'resolved' => 'Status']],
    ];

    public static function label(?string $value): string
    {
        return match ($value) {
            null, '' => 'Not recorded', 'open_sos' => 'Needs follow-up', 'finding_driver' => 'Finding driver', 'in_progress' => 'In progress',
            'pending' => 'Pending', 'awaiting_approval' => 'Awaiting price approval', 'purchased' => 'Items purchased',
            'processed' => 'Paid out', 'cod' => 'Delivery (legacy)', 'khidma' => 'KHIDMA Delivery', 'seller' => 'Seller delivery',
            default => ucfirst(str_replace('_', ' ', $value)),
        };
    }

    public function index(Request $request, string $module): View
    {
        $definition = self::MODULES[$module];
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', Rule::in($definition['statuses'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'paid', 'pending', 'failed', 'refunded', 'cancelled'])],
            'person' => ['nullable', 'uuid'],
            'order_type' => ['nullable', Rule::in(['purchase', 'chat', 'all'])],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $model = new $definition['model'];
        $columns = Schema::getColumnListing($model->getTable());
        $query = $model->newQuery()->with($definition['relations']);
        if ($module === 'marketplace-orders' && in_array('deal_method', $columns, true)) {
            $kind = $data['order_type'] ?? 'purchase';
            if ($kind === 'purchase') {
                $query->whereNotNull('deal_method');
            }
            if ($kind === 'chat') {
                $query->whereNull('deal_method');
            }
        }
        if (! empty($data['person'])) {
            $person = $data['person'];
            $fields = match ($module) {
                'transport-bookings', 'delivery-requests' => ['rider_id', 'driver_id'],
                'carpool-rides' => ['driver_id'], 'marketplace-orders' => ['buyer_id', 'seller_id'],
                'marketplace-listings' => ['seller_id'], 'driver-applications' => ['user_id'],
                'sos-alerts' => ['triggered_by'],
            };
            $query->where(function ($scoped) use ($fields, $person, $module): void {
                foreach ($fields as $field) {
                    $scoped->orWhere($field, $person);
                }
                if ($module === 'carpool-rides') {
                    $scoped->orWhereHas('bookings', fn ($bookings) => $bookings->where('rider_id', $person));
                }
            });
        }
        if ($term = trim($data['search'] ?? '')) {
            $query->where(function ($query) use ($definition, $term, $columns): void {
                $query->whereRaw('LOWER(CAST(id AS TEXT)) LIKE ?', ['%'.mb_strtolower($term).'%']);
                foreach ($definition['search'] as $column) {
                    if (in_array($column, $columns, true)) {
                        $query->orWhereLike($column, '%'.$term.'%');
                    }
                }
                foreach ($definition['relations'] as $relation) {
                    $query->orWhereHas($relation, fn ($related) => $related->whereLike('name', '%'.$term.'%'));
                }
            });
        }
        if (! empty($data['status'])) {
            $module === 'sos-alerts' ? $query->where('resolved', $data['status'] === 'resolved') : $query->where('status', $data['status']);
        }
        if (! empty($data['payment_status']) && in_array('payment_status', $columns, true)) {
            $query->where('payment_status', $data['payment_status']);
        }
        foreach (['from' => '>=', 'to' => '<='] as $field => $operator) {
            if (! empty($data[$field])) {
                $query->whereDate('created_at', $operator, $data[$field]);
            }
        }
        if ($module === 'sos-alerts') {
            $query->orderBy('resolved');
        } elseif ($module === 'driver-applications') {
            $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END");
        }
        $records = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $hasPayment = in_array('payment_status', $columns, true);
        $total = $model->newQuery()->count();

        return view('admin.records.index', compact('module', 'definition', 'records', 'hasPayment', 'total'));
    }

    public function show(Model $record, string $module): View
    {
        $definition = self::MODULES[$module];
        $record->load($definition['relations']);
        if ($module === 'carpool-rides') {
            $record->load('bookings.rider');
        }
        $history = Schema::hasTable('admin_activity') ? DB::table('admin_activity')->where('module', $module)->where('record_id', $record->getKey())->orderByDesc('id')->limit(20)->get() : collect();

        return view('admin.records.show', compact('record', 'module', 'definition', 'history'));
    }

    public static function cell(Model $record, string $field): mixed
    {
        return match ($field) {
            'shipping_charge' => $record->shipping_fee ?? $record->delivery?->fare ?? 0,
            'order_total' => (float) $record->amount + (float) ($record->shipping_fee ?? $record->delivery?->fare ?? 0),
            'shipping_status' => $record->deal_method !== 'delivery' ? 'Meetup' : ($record->fulfillment_method === 'seller' ? 'Seller sends item' : ($record->fulfillment_method === 'khidma' ? 'KHIDMA delivery' : ($record->payment_status === 'paid' ? 'Waiting for seller' : 'After payment'))),
            'order_kind' => $record->deal_method ? 'Purchase' : 'Chat only',
            'seats_available' => $record->seats_remaining.' / '.$record->total_seats,
            'location' => $record->lat.', '.$record->lng,
            'reference_type' => str_replace('_', ' ', (string) $record->reference_type),
            'rider_name' => $record->rider?->name ?? 'Former account',
            'driver_name' => $record->driver?->name ?? 'Not assigned',
            'buyer_name' => $record->buyer?->name ?? 'Former account',
            'seller_name' => ($record instanceof MarketplaceListing ? $record->user : $record->seller)?->name ?? 'Former account',
            'profile_name' => ($record instanceof SosAlert ? $record->user : $record->profile)?->name ?? 'Former account',
            'item_name' => $record->item?->name ?? 'Removed listing',
            default => $record->getAttribute($field),
        };
    }
}
