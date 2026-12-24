<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminActions
{
    public static function record(Request $request, string $module, string $id, string $action, array $before, array $after, ?string $reason = null): void
    {
        DB::table('admin_activity')->insert([
            'actor_id' => (string) $request->user()->getAuthIdentifier(), 'module' => $module,
            'record_id' => $id, 'action' => $action, 'reason' => $reason,
            'before_state' => json_encode($before, JSON_THROW_ON_ERROR),
            'after_state' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }

    public static function notify(array $people, string $type, string $title, string $body, string $referenceType, string $id): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }
        foreach (array_unique(array_filter($people)) as $person) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(), 'user_id' => $person, 'type' => $type, 'title' => $title,
                'body' => $body, 'reference_type' => $referenceType, 'reference_id' => $id,
                'is_read' => false, 'created_at' => now(),
            ]);
        }
    }

    public function cancel(Request $request, string $module, Model $record): void
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000'], 'expected_status' => ['required', 'string', 'max:40']]);
        DB::transaction(function () use ($request, $module, $record, $data): void {
            $locked = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            $allowed = match ($module) {
                'carpool-rides' => ['open', 'full'], 'marketplace-orders' => ['pending'],
                default => ['finding_driver', 'accepted'],
            };
            if ($locked->status !== $data['expected_status'] || ! in_array($locked->status, $allowed, true)
                || ($locked->payment_status !== null && $locked->payment_status !== 'unpaid')
                || $locked->pickup_phase === 'picked_up' || $locked->item_cost !== null) {
                throw ValidationException::withMessages(['record' => 'This record has changed, has a payment, or work has already started. Refresh and review it before taking further action.']);
            }
            $people = [$locked->rider_id, $locked->driver_id, $locked->buyer_id, $locked->seller_id];
            if ($module === 'carpool-rides') {
                $passengers = DB::table('carpool_bookings')->where('ride_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
                if ($passengers->contains(fn ($booking) => $booking->payment_status !== 'unpaid')) {
                    throw ValidationException::withMessages(['record' => 'A passenger has a payment requiring review. The ride and its bookings have not been changed.']);
                }
                $people = array_merge($people, $passengers->pluck('rider_id')->all());
                DB::table('carpool_bookings')->where('ride_id', $locked->id)->whereIn('status', ['pending', 'accepted'])->update(['status' => 'cancelled']);
                $locked->seats_remaining = $locked->total_seats;
            }
            if ($module === 'delivery-requests') {
                $orders = DB::table('marketplace_orders')->where('delivery_request_id', $locked->id)->lockForUpdate()->get();
                foreach ($orders as $order) {
                    if ($order->status !== 'pending' || $order->payment_status !== 'unpaid') {
                        throw ValidationException::withMessages(['record' => 'The linked purchase has progressed or has a payment. Review the marketplace order first.']);
                    }
                    DB::table('marketplace_orders')->where('id', $order->id)->update(['status' => 'cancelled']);
                    self::record($request, 'marketplace-orders', $order->id, 'cancelled', ['status' => $order->status], ['status' => 'cancelled'], $data['reason']);
                    self::notify([$order->buyer_id, $order->seller_id], 'admin_service_cancelled', 'Order cancelled', $data['reason'], 'marketplace_order', $order->id);
                }
            }
            if ($module === 'marketplace-orders' && $locked->delivery_request_id) {
                $delivery = DB::table('delivery_requests')->where('id', $locked->delivery_request_id)->lockForUpdate()->first();
                if (! $delivery || ! in_array($delivery->status, ['finding_driver', 'accepted'], true) || $delivery->payment_status !== 'unpaid' || $delivery->item_cost !== null) {
                    throw ValidationException::withMessages(['record' => 'The linked delivery has progressed or has a payment. Review it before cancelling this order.']);
                }
                DB::table('delivery_requests')->where('id', $delivery->id)->update(['status' => 'cancelled']);
                self::record($request, 'delivery-requests', $delivery->id, 'cancelled', ['status' => $delivery->status], ['status' => 'cancelled'], $data['reason']);
                self::notify([$delivery->rider_id, $delivery->driver_id], 'admin_service_cancelled', 'Delivery cancelled', $data['reason'], 'delivery_request', $delivery->id);
            }
            $before = ['status' => $locked->status];
            $locked->status = 'cancelled';
            $locked->save();
            self::record($request, $module, (string) $locked->id, 'cancelled', $before, ['status' => 'cancelled'], $data['reason']);
            $reference = ['transport-bookings' => 'transport_booking', 'carpool-rides' => 'carpool_ride', 'delivery-requests' => 'delivery_request', 'marketplace-orders' => 'marketplace_order'][$module];
            self::notify($people, 'admin_service_cancelled', 'Booking cancelled', $data['reason'], $reference, (string) $locked->id);
        }, 3);
    }
}
