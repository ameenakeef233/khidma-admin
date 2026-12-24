<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminMetrics
{
    public function attention(): array
    {
        $counts = [];
        foreach (['driver-applications.index' => ['driver_applications', 'status', 'pending'], 'sos-alerts.index' => ['sos_alerts', 'resolved', false], 'withdrawal-requests.index' => ['withdrawal_requests', 'status', 'pending']] as $route => [$table,$field,$value]) {
            $counts[$route] = Schema::hasTable($table) ? DB::table($table)->where($field, $value)->count() : null;
        }

        return $counts;
    }

    public function snapshot(): array
    {
        $count = static function (string $table, ?string $field = null, mixed $value = null): ?int {
            if (! Schema::hasTable($table)) {
                return null;
            }
            $query = DB::table($table);
            if ($field !== null) {
                $query->where($field, $value);
            }

            return $query->count();
        };
        $stats = [
            'users' => $count('profiles'), 'drivers' => $count('profiles', 'role', 2),
            'applications' => $count('driver_applications', 'status', 'pending'),
            'sos' => $count('sos_alerts', 'resolved', false),
            'withdrawals' => $count('withdrawal_requests', 'status', 'pending'),
            'listings' => $count('marketplace_listings', 'status', 'available'),
        ];
        $stats['available_drivers'] = Schema::hasTable('profiles') ? DB::table('profiles')->where('role', 2)->where('is_active', true)->count() : null;
        foreach (['rides' => 'transport_bookings', 'delivery' => 'delivery_requests', 'carpool' => 'carpool_rides', 'orders' => 'marketplace_orders'] as $key => $table) {
            if (! Schema::hasTable($table)) {
                $stats[$key] = null;

                continue;
            }
            $query = DB::table($table)->whereIn('status', $key === 'orders' ? ['pending'] : ($key === 'carpool' ? ['open', 'full', 'in_progress'] : ['finding_driver', 'accepted', 'awaiting_approval', 'purchased', 'in_progress']));
            if ($key === 'orders' && Schema::hasColumn($table, 'deal_method')) {
                $query->whereNotNull('deal_method');
            }
            if ($key === 'carpool' && Schema::hasColumn($table, 'departure_at')) {
                $query->where(fn ($q) => $q->where('status', 'in_progress')->orWhere('departure_at', '>=', now()));
            }
            $stats[$key] = $query->count();
        }
        $stats['awaiting_transfer'] = Schema::hasColumn('withdrawal_requests', 'amount') ? DB::table('withdrawal_requests')->where('status', 'approved')->sum('amount') : null;
        $stats['paid_out'] = Schema::hasColumn('withdrawal_requests', 'amount') ? DB::table('withdrawal_requests')->where('status', 'processed')->sum('amount') : null;
        $stats['verified_earnings'] = Schema::hasTable('earnings_ledger') ? DB::table('earnings_ledger')->sum('earned_amount') : null;

        return $stats;
    }
}
