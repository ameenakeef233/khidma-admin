<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = Profile::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'ilike', '%'.$request->search.'%')
                    ->orWhere('email', 'ilike', '%'.$request->search.'%');
            });
        }

        $users = $query->orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function show(Profile $user)
    {
        return view('admin.users.show', compact('user'));
    }

    public function update(Request $request, Profile $user)
    {
        $request->validate(['role' => 'required|integer|in:1,2,3']);
        $user->update([
            'role' => $request->role,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('users.show', $user)->with('success', 'User dikemaskini.');
    }

    public function destroy(Profile $user)
    {
        if (Schema::hasTable('campus_circles') && DB::table('campus_circles')->where('owner_id', $user->id)->exists()) {
            return redirect()->route('users.show', $user)->withErrors(['circle' => 'Transfer ownership or delete this user’s Circles before deleting the account.']);
        }
        try {
            $user->delete();
        } catch (QueryException $error) {
            if (($error->errorInfo[0] ?? '') !== '23503') {
                throw $error;
            }

            return redirect()->route('users.show', $user)->withErrors(['circle' => 'This account has protected records. Resolve ownership and retained activity before deleting it.']);
        }

        return redirect()->route('users.index')->with('success', 'User dipadam.');
    }
}
