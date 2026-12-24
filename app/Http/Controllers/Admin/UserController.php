<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['role' => ['nullable', Rule::in([1, 2, 3])], 'search' => ['nullable', 'string', 'max:160'], 'availability' => ['nullable', Rule::in(['available', 'offline'])]]);
        $query = Profile::query();
        if (! empty($data['role'])) {
            $query->where('role', $data['role']);
        }
        if (! empty($data['availability'])) {
            $query->where('role', 2)->where('is_active', $data['availability'] === 'available');
        }
        if ($term = trim($data['search'] ?? '')) {
            $query->where(fn ($q) => $q->whereLike('name', '%'.$term.'%')->orWhereLike('email', '%'.$term.'%')->orWhereRaw('LOWER(CAST(id AS TEXT)) LIKE ?', ['%'.mb_strtolower($term).'%']));
        }
        $users = $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(Profile $user): View
    {
        $history = Schema::hasTable('admin_activity') ? DB::table('admin_activity')->where('module', 'users')->where('record_id', $user->id)->latest('id')->limit(20)->get() : collect();

        return view('admin.users.show', compact('user', 'history'));
    }

    public function edit(Profile $user): RedirectResponse
    {
        return redirect()->route('users.show', $user);
    }

    public function update(Request $request, Profile $user): RedirectResponse
    {
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:100'], 'role' => ['required', 'integer', Rule::in([1, 2, 3])], 'expected_role' => ['nullable', 'integer'], 'set_offline' => ['sometimes', 'boolean']]);
        DB::transaction(function () use ($request, $user, $data): void {
            $locked = Profile::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (isset($data['expected_role']) && (int) $data['expected_role'] !== (int) $locked->role) {
                throw ValidationException::withMessages(['role' => 'This profile changed while you were editing. Reload it before saving.']);
            }
            $before = ['role' => $locked->role, 'is_active' => $locked->is_active];
            $locked->forceFill([
                'name' => $data['name'] ?? $locked->name, 'role' => $data['role'],
                'is_active' => (int) $data['role'] === 2 && (int) $locked->role === 2 && $locked->is_active && ! $request->boolean('set_offline'),
            ])->save();
            AdminActions::record($request, 'users', $locked->id, 'updated', $before, ['role' => $locked->role, 'is_active' => $locked->is_active]);
        }, 3);

        return redirect()->route('users.show', $user)->with('success', 'Campus profile updated. Driver availability is controlled from the app.');
    }

    public function destroy(Request $request, Profile $user): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $user): void {
                $locked = Profile::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if (Schema::hasTable('campus_circles') && DB::table('campus_circles')->where('owner_id', $user->id)->exists()) {
                    throw ValidationException::withMessages(['circle' => 'Transfer ownership or delete this user’s Circles before deleting the account.']);
                }
                foreach ([
                    'transport_bookings' => ['rider_id', 'driver_id'], 'delivery_requests' => ['rider_id', 'driver_id'],
                    'carpool_rides' => ['driver_id'], 'carpool_bookings' => ['rider_id'],
                    'marketplace_listings' => ['seller_id'], 'marketplace_orders' => ['buyer_id', 'seller_id'],
                    'withdrawal_requests' => ['driver_id'], 'earnings_ledger' => ['beneficiary_id'],
                    'campus_messages' => ['sender_id', 'recipient_id'], 'community_reviews' => ['reviewer_id', 'subject_id'],
                ] as $table => $fields) {
                    if (! Schema::hasTable($table)) {
                        continue;
                    }
                    foreach ($fields as $field) {
                        if (Schema::hasColumn($table, $field) && DB::table($table)->where($field, $locked->id)->exists()) {
                            throw ValidationException::withMessages(['profile' => 'This profile has retained activity. Remove driver access or take it offline instead. No service or payment history has been deleted.']);
                        }
                    }
                }
                $locked->delete();
                AdminActions::record($request, 'users', $user->id, 'profile_deleted', ['role' => $locked->role], []);
            }, 3);
        } catch (ValidationException $error) {
            return redirect()->route('users.show', $user)->withErrors($error->errors());
        } catch (QueryException $error) {
            if (! in_array((string) $error->getCode(), ['23503', '23000'], true)) {
                throw $error;
            }

            return redirect()->route('users.show', $user)->withErrors(['profile' => 'This profile has protected records. Resolve ownership and retained activity first.']);
        }

        return redirect()->route('users.index')->with('success','Unused campus profile removed. Sign-in identities are managed separately through Supabase Auth.');
    }
}
