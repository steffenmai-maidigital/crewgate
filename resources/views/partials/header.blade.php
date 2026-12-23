{{-- Kopfzeile (Standard 03): am Rechner eine Zeile, am Telefon Marke und Menüknopf.
     $home      Ziel der Marke
     $primary   Hauptpunkte      [['label' => …, 'url' => …, 'active' => bool, 'icon' => …], …]
     $manage    Verwaltungspunkte, gleiche Form; ab drei Punkten im Aufklappmenü „Verwaltung“
     $person    ['name' => …, 'detail' => …] oder null (nicht angemeldet)
     $signIn    Adresse der Anmeldung für Gäste oder null

     Header (standard 03): one row on desktops, brand and menu button on phones.
     $home      target of the brand
     $primary   main items       [['label' => …, 'url' => …, 'active' => bool, 'icon' => …], …]
     $manage    administration items, same shape; three or more go into the "Administration" drop-down
     $person    ['name' => …, 'detail' => …] or null (not signed in)
     $signIn    sign-in address for guests or null --}}
@php
    $company = \App\Models\Setting::get('brand_company_name') ?: config('product.name');
    $logo = \App\Models\Setting::get('brand_logo_path') ?: config('product.symbol');
    if (count($manage) < 3) {
        $primary = [...$primary, ...$manage];
        $manage = [];
    }
    $locales = ['de' => ['Deutsch', 'img/flag-de.svg'], 'en' => ['English', 'img/flag-gb.svg']];
@endphp
<header class="top">
    <div class="top-bar">
        <a class="brand" href="{{ $home }}">
            <img src="{{ asset($logo) }}" alt=""><span>{{ $company }}</span>
        </a>
        <button type="button" class="menu-button" aria-expanded="false" aria-controls="top-menu"><x-icon name="menu" />{{ __('Menü') }}</button>
        <div class="top-menu" id="top-menu">
            <nav aria-label="{{ __('Hauptmenü') }}">
                @foreach($primary as $item)
                    <a href="{{ $item['url'] }}" @class(['top-link', 'active' => $item['active']]) @if($item['active']) aria-current="page" @endif>@isset($item['icon'])<x-icon :name="$item['icon']" />@endisset{{ $item['label'] }}</a>
                @endforeach
                @if($manage)
                    <details>
                        <summary @class(['active' => collect($manage)->contains('active', true)])>{{ __('Verwaltung') }}<x-icon name="chevron-down" /></summary>
                        <div class="drop">
                            @foreach($manage as $item)
                                <a href="{{ $item['url'] }}" @class(['active' => $item['active']]) @if($item['active']) aria-current="page" @endif><x-icon :name="$item['icon']" />{{ $item['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </nav>
            <div class="who">
                <details class="lang-switch">
                    <summary title="{{ __('Sprache wählen') }}"><x-icon name="globe" /><span class="sr-only">{{ __('Sprache wählen') }}: </span>{{ strtoupper(app()->getLocale()) }}<x-icon name="chevron-down" /></summary>
                    <div class="drop">
                        @foreach($locales as $code => [$label, $flag])
                            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"><img class="flag" src="{{ asset($flag) }}" alt=""> {{ $label }}@if(app()->getLocale() === $code)<x-icon name="check" class="tick" />@endif</a>
                        @endforeach
                    </div>
                </details>
                <button type="button" class="top-link" id="theme-toggle" title="{{ __('Hell/Dunkel umschalten') }}"><x-icon name="contrast" /><span class="theme-label">{{ __('Hell/Dunkel umschalten') }}</span></button>
                @if($person)
                    <details>
                        <summary><x-icon name="user" /><span class="name">{{ $person['name'] }}</span><x-icon name="chevron-down" /></summary>
                        <div class="drop">
                            <div class="drop-head">{{ $person['name'] }}@if(! empty($person['detail']))<small>{{ $person['detail'] }}</small>@endif</div>
                            <a href="{{ route('account') }}"><x-icon name="key" />{{ __('Mein Konto') }}</a>
                            <a href="{{ route('help') }}"><x-icon name="help" />{{ __('Hilfe') }}</a>
                            <form method="post" action="{{ route('logout') }}">@csrf<button><x-icon name="exit" />{{ __('Abmelden') }}</button></form>
                        </div>
                    </details>
                @elseif($signIn)
                    <a class="top-link" href="{{ $signIn }}"><x-icon name="enter" />{{ __('Anmelden') }}</a>
                @endif
            </div>
        </div>
    </div>
</header>
<script>
    // Menüs der Kopfzeile: am Telefon klappt „Menü“ alles auf, am Rechner schließen sich Aufklappmenüs beim
    // Klick daneben und mit Escape. Hell/Dunkel merkt sich die Wahl (Standard 03: localStorage „theme“)
    // Header menus: on phones "menu" unfolds everything, on desktops drop-downs close on an outside click
    // and with Escape. Light/dark remembers the choice (standard 03: localStorage "theme")
    (function () {
        const menu = document.getElementById('top-menu');
        const button = document.querySelector('.menu-button');
        const drops = menu.querySelectorAll('details');
        const narrow = window.matchMedia('(max-width: 53.75em)');
        function show(open) {
            menu.classList.toggle('open', open);
            button.setAttribute('aria-expanded', open);
            drops.forEach(function (d) { d.open = open && narrow.matches; });
        }
        button.addEventListener('click', function () { show(!menu.classList.contains('open')); });
        narrow.addEventListener('change', function () { show(false); });
        document.addEventListener('click', function (e) {
            if (!narrow.matches) drops.forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
        });
        menu.parentElement.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            if (narrow.matches) { show(false); button.focus(); return; }
            drops.forEach(function (d) { if (d.open) { d.open = false; d.querySelector('summary').focus(); } });
        });
        document.getElementById('theme-toggle').addEventListener('click', function () {
            const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = next;
            try { localStorage.setItem('theme', next); } catch (e) {}
        });
    })();
</script>
