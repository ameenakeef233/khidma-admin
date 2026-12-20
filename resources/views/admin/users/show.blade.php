@extends('layouts.admin')
@section('content')
<h1 class="text-2xl font-bold mb-6">User: {{ $user->name }}</h1>
@error('circle')<p class="mb-4 p-4 bg-red-100 text-red-800 rounded">{{ $message }}</p>@enderror
<a class="inline-block mb-4 text-blue-700 underline" href="{{ route('driver-earnings.show',$user->id) }}">Earnings & withdrawal statement</a>
<div class="bg-white p-6 rounded shadow max-w-lg">
<p class="mb-4"><strong>ID:</strong> <x-admin-identifier :value="$user->id" /></p>
<p class="mb-4"><strong>Email:</strong> {{ $user->email }}</p>
<form method="POST" action="{{ route('users.update', $user) }}">
@csrf
@method('PUT')
<label class="block mb-2 text-sm font-medium">Role</label>
<select name="role" class="border rounded px-3 py-2 w-full mb-4">
<option value="1" @selected($user->role==1)>User</option>
<option value="2" @selected($user->role==2)>Driver</option>
<option value="3" @selected($user->role==3)>Admin</option>
</select>
<label class="inline-flex items-center mb-4">
<input type="checkbox" name="is_active" value="1" @checked($user->is_active) class="mr-2"> Active (terima tempahan)
</label>
<div class="flex gap-2">
<button class="bg-green-600 text-white px-4 py-2 rounded">Save</button>
</div>
</form>
<form method="POST" action="{{ route('users.destroy', $user) }}" class="mt-4" onsubmit="return confirm('Padam user ini?')">
@csrf
@method('DELETE')
<button class="bg-red-600 text-white px-4 py-2 rounded">Delete User</button>
</form>
</div>
@endsection
