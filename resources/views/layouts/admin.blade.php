<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') · KHIDMA Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-app">
<a class="admin-skip" href="#admin-main">Skip to content</a>
<div class="admin-shell">
    <aside id="admin-sidebar" class="admin-sidebar" aria-label="Main navigation">
        <a href="{{ route('dashboard') }}" class="admin-brand"><span class="admin-brand-icon">K</span><span>KHIDMA<small>ADMIN WORKSPACE</small></span></a>
        <button type="button" class="admin-sidebar-close" data-close-menu aria-label="Close navigation">×</button>
        <p class="admin-nav-label">Overview</p>
        <nav>
            @foreach([
                'dashboard'=>['Dashboard','◈'], 'users.index'=>['People','◉'], 'driver-applications.index'=>['Driver applications','◇'],
                'sos-alerts.index'=>['SOS alerts','!'], 'community-reports.index'=>['Community reports','▤'],
                'transport-bookings.index'=>['Private rides','↗'], 'carpool-rides.index'=>['Carpool','⇄'],
                'delivery-requests.index'=>['Delivery','□'], 'marketplace-listings.index'=>['Listings','▦'],
                'marketplace-orders.index'=>['Orders','≡'], 'withdrawal-requests.index'=>['Withdrawals','↙'],
            ] as $route => [$label,$symbol])
                @php($active = $route === 'dashboard' ? request()->routeIs('dashboard') : request()->routeIs(str_replace('.index','.*',$route)))
                <a href="{{ route($route) }}" class="admin-nav-link {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif><span class="admin-nav-symbol" aria-hidden="true">{{ $symbol }}</span>{{ $label }}<span class="admin-nav-count" data-admin-attention="{{ $route }}" @if(empty($adminAttention[$route])) hidden @endif>{{ ($adminAttention[$route] ?? 0) > 99 ? '99+' : ($adminAttention[$route] ?? 0) }}</span></a>
            @endforeach
        </nav>
        <div class="admin-sidebar-footer"><span>{{ auth()->user()?->name }}</span><small>Authorized administrator</small><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out ↗</button></form></div>
    </aside>
    <div class="admin-mobile-backdrop" data-close-menu></div>
    <div class="admin-workspace">
        <header class="admin-topbar">
            <button type="button" class="admin-menu-button" aria-controls="admin-sidebar" aria-expanded="false" data-menu-toggle aria-label="Toggle navigation">☰</button>
            <span class="admin-topbar-label">Campus operations <small class="hidden sm:inline">· MYT</small></span>
            <div class="admin-sync"><span class="admin-sync-dot"></span><span data-sync-label>Updated {{ now()->timezone(config('admin.timezone'))->format('H:i:s') }}</span><button type="button" data-refresh-admin aria-label="Refresh current data">↻</button></div>
        </header>
        <main id="admin-main" class="admin-main" tabindex="-1">
            <div data-admin-content data-synced-at="{{ now()->timezone(config('admin.timezone'))->format('H:i:s') }}">
                @if(session('success'))<div role="status" class="admin-flash success">✓ {{ session('success') }}</div>@endif
                @if($errors->any())<div role="alert" class="admin-flash error"><strong>Check the following</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('content')
            </div>
        </main>
    </div>
</div>
<dialog id="admin-confirm" class="admin-dialog"><form method="dialog"><p class="admin-eyebrow">Confirm action</p><h2>Continue with this change?</h2><p data-confirm-message></p><div class="admin-dialog-actions"><button class="admin-button secondary" value="cancel">Go back</button><button class="admin-button" value="confirm">Confirm</button></div></form></dialog>
<script>
async function copyAdminIdentifier(button, event) {
    event?.preventDefault();
    event?.stopPropagation();
    try {
        if(navigator.clipboard?.writeText) await navigator.clipboard.writeText(button.dataset.fullId);
        else { const input=document.createElement('textarea');input.value=button.dataset.fullId;input.style.position='fixed';input.style.opacity='0';document.body.appendChild(input);input.select();const ok=document.execCommand('copy');input.remove();if(!ok)throw new Error(); }
        button.title='Copied';button.setAttribute('aria-label','Copied full ID');
    } catch(_) { button.title='Could not copy. Select the full ID from the tooltip.'; }
}
</script>
@stack('scripts')
</body>
</html>
