@extends('layout')
@section('title', __('Anmelden'))
@section('content')
    @php($demo = (bool) config('demo.enabled'))
    <div @class(['auth', 'with-demo' => $demo])>
        <div class="panel login-box">
            <div class="auth-brand">
                @php($logo = \App\Models\Setting::get('brand_logo_path'))
                <img src="{{ $logo ? asset($logo) : asset('img/crewgate.svg') }}" alt="">
                <strong>{{ \App\Models\Setting::get('brand_company_name') ?: 'CrewGate' }}</strong>
                <span class="hint">{{ __('Eintritt, Wechsel, Austritt – alle Abteilungen auf einem Laufzettel') }}</span>
            </div>
            <h1>{{ __('Anmelden') }}</h1>
            <p class="hint">
                @if($demo)
                    {{ __('Melden Sie sich mit einem der Demo-Konten an.') }}
                @elseif($directory)
                    {{ __('Melden Sie sich mit Ihrem Firmenkonto (Windows-Anmeldung) oder mit Ihrem CrewGate-Konto an.') }}
                @else
                    {{ __('Melden Sie sich mit Ihrem CrewGate-Konto an.') }}
                @endif
            </p>
            <form method="post" action="{{ route('login.post') }}">
                @csrf
                <label for="username">{{ __('Benutzername') }}</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" autofocus required
                       autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false">
                <label for="password">{{ __('Passwort') }}</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <button class="primary">{{ __('Anmelden') }}</button>
            </form>
            @include('partials.legal-links')
        </div>
        @if($demo)
            <section class="panel demo-accounts" aria-labelledby="demo-title">
                <h2 id="demo-title">{{ __('Demo-Modus aktiv') }}</h2>
                <p>{{ __('Passwort für alle Konten:') }} <code>demo</code></p>
                <dl>
                    @foreach([
                        'anna.hr' => __('HR: legt Vorgänge an und schließt sie ab'),
                        'petra.chef' => __('Vorgesetzte im Vertrieb: pflegt Angaben'),
                        'karl.chef' => __('Vorgesetzter in der Produktion'),
                        'tim.it' => __('IT: quittiert'),
                        'eva.einkauf' => __('Einkauf: quittiert'),
                        'frank.facility' => __('Facility: quittiert'),
                        'rita.audit' => __('Revision: Protokoll und Bericht'),
                        'max.admin' => __('Administrator: richtet alles ein'),
                    ] as $account => $what)
                        <div><dt><code>{{ $account }}</code></dt><dd>{{ $what }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif
    </div>
@endsection
