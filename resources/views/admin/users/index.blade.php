@extends('layouts.admin')
@section('content')
<h1 class="text-2xl font-bold mb-6">Users</h1>
<form method="GET" class="mb-4 flex gap-2">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama/email" class="border rounded px-3 py-2 text-sm">
    <select name="role" class="border rounded px-3 py-2 text-sm">
        <option value="">Semua Role</option>
        <option value="1" @selected(request('role')=='1')>User</option>
        <option value="2" @selected(request('role')=='2')>Driver</option>
        <option value="3" @selected(request('role')=='3')>Admin</option>
    </select>
    <button class="bg-gray-800 text-white px-4 py-2 rounded text-sm">Filter</button>
</form>
<div class="bg-white rounded shadow overflow-hidden">
<table class="w-full text-sm">
<thead class="bg-gray-50 text-left">
<tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Role</th><th class="p-3">Active</th><th class="p-3"></th></tr>
</thead>
<tbody>
@foreach($users as $user)
<tr class="border-t">
<td class="p-3">{{ $user->name }}</td>
<td class="p-3">{{ $user->email }}</td>
<td class="p-3">{{ ['1'=>'User','2'=>'Driver','3'=>'Admin'][$user->role] ?? $user->role }}</td>
<td class="p-3">{{ $user->is_active ? 'Yes' : 'No' }}</td>
<td class="p-3"><a href="{{ route('users.show', $user) }}" class="text-blue-600">View</a></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection