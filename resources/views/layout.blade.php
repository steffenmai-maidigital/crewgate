<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CrewGate') · CrewGate</title>
    @include('partials.head')
</head>
<body>
<a class="skip-link" href="#content">{{ __('Zum Inhalt springen') }}</a>
@if(config('test.enabled'))
    <div class="test-banner">TESTSYSTEM</div>
@endif
@php
    $u = session('ldap_user');
    $is = fn (string $right) => (bool) ($u[$right] ?? false);
    $item = fn (string $label, string $icon, string $route, string ...$active) => [
        'label' => $label, 'icon' => $icon, 'url' => route($route), 'active' => request()->routeIs($route, ...$active),
    ];
    // Hauptpunkte: die tägliche Arbeit. Alles zum Einrichten steht unter „Verwaltung“
    // Main items: the daily work. Everything for setting up is under "Administration"
    $primary = ! $u ? [] : array_filter([
        $item(__('Übersicht'), 'home', 'dashboard', 'onboardings.show'),
        $is('can_create') ? $item(__('Neuer Vorgang'), 'plus', 'onboardings.create', 'onboardings.import*') : null,
        $is('is_hr') || $is('is_admin') || $is('is_auditor') ? $item(__('Protokoll'), 'history', 'logs') : null,
    ]);
    $maintains = $is('is_admin') || $is('is_hr') || ! empty($u['role_ids']);
    $manage = ! $u ? [] : array_filter([
        $is('is_hr') || $is('is_admin') ? $item(__('Prozesse'), 'route', 'processes.index') : null,
        $maintains ? $item(__('Felder'), 'form', 'admin.fields') : null,
        $maintains ? $item(__('Produkte'), 'box', 'admin.products') : null,
        $is('is_admin') ? $item(__('Rollen'), 'building', 'admin.roles') : null,
        $is('is_admin') ? $item(__('Benutzer'), 'users', 'admin.users') : null,
        $is('is_admin') ? $item(__('Mail-Log'), 'mail', 'admin.maillog') : null,
        $is('is_admin') ? $item(__('Einstellungen'), 'settings', 'admin.settings') : null,
    ]);
@endphp
@include('partials.header', [
    'home' => $u ? route('dashboard') : route('login'),
    'primary' => array_values($primary),
    'manage' => array_values($manage),
    'person' => $u ? ['name' => $u['name'] ?? '', 'detail' => $u['department'] ?? null] : null,
    'signIn' => null,
])
<main id="content" tabindex="-1">
    @if(session('ok'))<div class="flash ok" role="status"><x-icon name="check-circle" /><div>{{ session('ok') }}</div></div>@endif
    @if(session('warning'))<div class="flash warn" role="alert"><x-icon name="alert" /><div>{{ session('warning') }}</div></div>@endif
    @if($errors->any())
        <div class="flash err" role="alert"><x-icon name="alert" /><div>
            @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div></div>
    @endif
    @yield('content')
</main>
@include('partials.footer', ['signedIn' => (bool) $u])
<script>
    // Reste des entfernten Fuchs-Helfers (cg-fox-*, cg-fuchs-*) einmal aus dem Browser räumen
    // Clear leftovers of the removed fox helper (cg-fox-*, cg-fuchs-*) from the browser once
    ['localStorage', 'sessionStorage'].forEach(function (name) {
        try {
            var store = window[name];
            for (var i = store.length - 1; i >= 0; i--) {
                var key = store.key(i);
                if (key && /^cg-(fox|fuchs)-/.test(key)) store.removeItem(key);
            }
        } catch (e) { /* Speicher gesperrt / storage blocked */ }
    });
    // Doppelklick auf „Anlegen“ oder „Absenden“: dasselbe Formular nur einmal schicken
    // Double click on "create" or "submit": send the same form only once
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (e.defaultPrevented || form.method !== 'post') return;
        if (form.dataset.sent) { e.preventDefault(); return; }
        form.dataset.sent = '1';
        setTimeout(function () { delete form.dataset.sent; }, 10000);
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) document.querySelectorAll('form[data-sent]').forEach(function (f) { delete f.dataset.sent; });
    });
</script>
</body>
</html>
