<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Khidma Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <aside class="w-64 bg-gray-900 text-white flex-shrink-0">
            <div class="p-4 text-xl font-bold border-b border-gray-700">Khidma Admin</div>
            <nav class="p-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Dashboard</a>
                <a href="{{ route('users.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Users</a>
                <a href="{{ route('community-reports.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Community Reports</a>
                <a href="{{ route('driver-applications.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Driver Applications</a>
                <a href="{{ route('sos-alerts.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">SOS Alerts</a>
                <a href="{{ route('transport-bookings.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Transport Bookings</a>
                <a href="{{ route('carpool-rides.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Carpool Rides</a>
                <a href="{{ route('delivery-requests.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Delivery Requests</a>
                <a href="{{ route('marketplace-listings.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Marketplace Listings</a>
                <a href="{{ route('marketplace-orders.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Marketplace Orders</a>
                <a href="{{ route('withdrawal-requests.index') }}" class="block px-3 py-2 rounded hover:bg-gray-800">Withdrawal Requests</a>
            </nav>
            <div class="p-4 border-t border-gray-700 mt-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm">Log Out</button>
                </form>
            </div>
        </aside>
        <main class="flex-1 p-8">
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
<script>
    async function copyAdminIdentifier(button) {
        const id = button.dataset.fullId;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(id);
            } else {
                const input = document.createElement('textarea');
                input.value = id;
                input.style.position = 'fixed';
                input.style.opacity = '0';
                document.body.appendChild(input);
                input.select();
                const copied = document.execCommand('copy');
                input.remove();
                if (!copied) throw new Error('Copy failed');
            }
            button.title = 'Copied';
            button.setAttribute('aria-label', 'Copied full ID');
        } catch (_) {
            button.title = 'Copy failed';
        }
    }
</script>
</body>
</html>
