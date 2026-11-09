@extends('layouts.admin')
@section('content')
<h1 class="text-2xl font-bold mb-6">Dashboard</h1>
<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Total Users</div><div class="text-2xl font-bold">{{ $stats['total_users'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Total Drivers</div><div class="text-2xl font-bold">{{ $stats['total_drivers'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Active Now</div><div class="text-2xl font-bold text-green-600">{{ $stats['active_drivers'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Pending Driver Apps</div><div class="text-2xl font-bold text-orange-600">{{ $stats['pending_driver_applications'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Unresolved SOS</div><div class="text-2xl font-bold text-red-600">{{ $stats['unresolved_sos'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Transport Bookings</div><div class="text-2xl font-bold">{{ $stats['total_bookings'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Carpool Rides</div><div class="text-2xl font-bold">{{ $stats['total_carpool_rides'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Deliveries</div><div class="text-2xl font-bold">{{ $stats['total_deliveries'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Marketplace Listings</div><div class="text-2xl font-bold">{{ $stats['total_listings'] }}</div></div>
    <div class="bg-white p-4 rounded shadow"><div class="text-sm text-gray-500">Pending Withdrawals</div><div class="text-2xl font-bold text-orange-600">{{ $stats['pending_withdrawals'] }}</div></div>
</div>
@endsection