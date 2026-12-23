{{-- Gemeinsamer <head>-Teil: Symbole, Stylesheet, Firmenfarben, Hell/Dunkel. Darf auch auf Fehlerseiten
     nicht scheitern, darum Einstellungen nur in try.

     Shared <head> part: icons, stylesheet, company colours, light/dark. Must not fail on error pages
     either, therefore settings only inside try. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" type="image/svg+xml" href="{{ asset(config('product.symbol')) }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('version.build') }}">
@php
    try {
        $brandCss = \App\Support\BrandColors::css(
            \App\Models\Setting::get('brand_header_color'),
            \App\Models\Setting::get('brand_accent_color'),
            \App\Models\Setting::get('brand_footer_color'),
        );
    } catch (\Throwable $e) {
        $brandCss = '';
    }
@endphp
@if($brandCss)<style>{!! $brandCss !!}</style>@endif
<script>
    // Hell/Dunkel (Standard 03): gespeicherte Wahl, sonst Systemeinstellung
    // Light/dark (Standard 03): saved choice, otherwise system setting
    (function () {
        var t = null; try { t = localStorage.getItem('theme'); } catch (e) {}
        document.documentElement.dataset.theme = t || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    })();
</script>
