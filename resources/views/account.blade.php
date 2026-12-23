@extends('layout')
@section('title', __('Mein Konto'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Mein Konto') }}</h1>
        <p>{{ $user->name }}@if($user->is_admin ?? false) <span class="badge info">{{ __('Administrator') }}</span>@endif · {{ __('Benutzername') }}: <code>{{ $user->username }}</code> · {{ __('Herkunft') }}: {{ $user->origin() }}@if($user->email) · {{ $user->email }}@endif</p>
    </div>

    @if($mustChange)
        <div class="flash warn"><x-icon name="alert" /><div>{{ __('Ihr Passwort ist ein Startpasswort. Bitte vergeben Sie jetzt ein eigenes – vorher ist die Anwendung gesperrt.') }}</div></div>
    @endif
    @if($mfaPending)
        <div class="flash warn"><x-icon name="alert" /><div>{{ __('Für Ihre Gruppe ist die Zwei-Faktor-Anmeldung vorgeschrieben. Bitte richten Sie sie jetzt ein – vorher ist die Anwendung gesperrt.') }}</div></div>
    @endif

    @if($user->isLocal())
        <div class="panel">
            <h2>{{ __('Passwort ändern') }}</h2>
            <form method="post" action="{{ route('account.password') }}" class="narrow-form">
                @csrf @method('PUT')
                <label for="current">{{ __('Bisheriges Passwort') }}</label>
                <input type="password" id="current" name="current" required autocomplete="current-password">
                <label for="password">{{ __('Neues Passwort (mindestens 8 Zeichen)') }}</label>
                <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8">
                <label for="password_confirmation">{{ __('Neues Passwort wiederholen') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                <div class="form-actions"><button class="primary">{{ __('Passwort speichern') }}</button></div>
            </form>
        </div>
    @else
        <div class="panel">
            <h2>{{ __('Verzeichniskonto') }}</h2>
            <p>{{ __('Sie melden sich mit Ihrem Firmenkonto an. Das Passwort ändern Sie dort, nicht hier.') }}</p>
        </div>
    @endif

    @if($policy !== \App\Support\Mfa::OFF)
    <div class="panel">
        <h2>{{ __('Zwei-Faktor-Anmeldung') }}</h2>
        @if($codes)
            <div class="flash ok"><x-icon name="check-circle" /><div>
                <b>{{ __('Wiederherstellungscodes – jetzt notieren oder ausdrucken!') }}</b><br>
                {{ __('Jeder Code funktioniert genau einmal, falls das Handy fehlt. Sie werden nur jetzt angezeigt.') }}
            </div></div>
            <div class="codes">@foreach($codes as $c)<div>{{ $c }}</div>@endforeach</div>
        @endif

        @if($user->hasTwoFactor())
            <p><span class="badge done"><x-icon name="check" />{{ __('eingeschaltet') }}</span>
                {{ __('seit :datum. Bei jeder Anmeldung wird zusätzlich ein Code aus der App abgefragt.', ['datum' => $user->two_factor_confirmed_at->format('d.m.Y')]) }}
                {{ __('Noch :n Wiederherstellungscodes übrig.', ['n' => count($user->two_factor_recovery_codes ?? [])]) }}</p>
            @php($confirmation = $user->isLocal() ? __('Zur Bestätigung Ihr Passwort') : __('Zur Bestätigung ein aktueller Code aus der App'))
            <div class="row">
                <form method="post" action="{{ route('account.2fa.codes') }}">
                    @csrf
                    <label for="codes-confirm">{{ __('Neue Wiederherstellungscodes') }} <span class="hint">({{ $confirmation }})</span></label>
                    <div class="joined"><input type="password" id="codes-confirm" name="password" required autocomplete="{{ $user->isLocal() ? 'current-password' : 'one-time-code' }}"><button class="secondary">{{ __('Neu erzeugen') }}</button></div>
                </form>
                @if($policy !== \App\Support\Mfa::REQUIRED)
                    <form method="post" action="{{ route('account.2fa.disable') }}">
                        @csrf @method('DELETE')
                        <label for="disable-confirm">{{ __('Ausschalten') }} <span class="hint">({{ $confirmation }})</span></label>
                        <div class="joined"><input type="password" id="disable-confirm" name="password" required autocomplete="{{ $user->isLocal() ? 'current-password' : 'one-time-code' }}"><button class="danger">{{ __('Ausschalten') }}</button></div>
                    </form>
                @else
                    <p class="hint">{{ __('Für Ihre Gruppe ist die Zwei-Faktor-Anmeldung vorgeschrieben und kann nicht ausgeschaltet werden.') }}</p>
                @endif
            </div>
        @elseif($setup)
            <ol>
                <li>{{ __('Authenticator-App öffnen (z. B. Aegis, FreeOTP, Google oder Microsoft Authenticator).') }}</li>
                <li>{{ __('Diesen QR-Code scannen – oder den Schlüssel von Hand eingeben.') }}</li>
                <li>{{ __('Den angezeigten 6-stelligen Code unten eintragen.') }}</li>
            </ol>
            <div class="mfa-setup">
                <div class="qr">{!! $setup['qr'] !!}</div>
                <div>
                    <div class="hint">{{ __('Schlüssel') }}</div>
                    <code>{{ $setup['secret'] }}</code>
                    <form method="post" action="{{ route('account.2fa.confirm') }}">
                        @csrf
                        <label for="code">{{ __('Code aus der App') }}</label>
                        <div class="joined"><input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required><button class="primary">{{ __('Einschalten') }}</button></div>
                    </form>
                </div>
            </div>
        @else
            <p>{{ __('Schützt das Konto zusätzlich mit einem Code aus einer Authenticator-App auf dem Handy.') }}
                @if($policy === \App\Support\Mfa::REQUIRED)<b>{{ __('Für Ihre Gruppe ist das vorgeschrieben.') }}</b>@else {{ __('Empfohlen für alle, die Daten pflegen.') }}@endif</p>
            <form method="post" action="{{ route('account.2fa.start') }}">@csrf<button class="primary">{{ __('Zwei-Faktor einrichten') }}</button></form>
        @endif
    </div>
    @endif
@endsection
