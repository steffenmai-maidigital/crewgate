@extends('layout')
@section('title', __('Benutzer'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Benutzer') }}</h1>
        <a class="btn secondary" href="#new"><x-icon name="plus" />{{ __('Konto anlegen') }}</a>
        <p>
            {{ __('Eigene Konten melden sich mit Benutzername und Passwort an; Rechte und Abteilungen vergeben Sie hier.') }}
            @if($directory)
                {{ __('Verzeichniskonten entstehen bei der ersten Anmeldung; ihre Rechte kommen aus den Gruppen (Einstellungen → Berechtigungen).') }}
            @else
                {{ __('Ein Verzeichnis (Active Directory / LDAP) lässt sich unter Einstellungen → Anmeldung einschalten.') }}
            @endif
        </p>
    </div>

    @if($credentials)
        <div class="panel notice credentials">
            <h2>{{ __('Zugangsdaten') }}</h2>
            <p>{{ __('Das Passwort wird nur jetzt angezeigt. Bitte sicher weitergeben.') }}</p>
            <p class="big"><code>{{ $credentials['username'] }}</code> · <code>{{ $credentials['password'] }}</code></p>
        </div>
    @endif

    <div class="panel">
        <form method="get" class="search-bar">
            <div><label for="search">{{ __('Suche') }}</label><input type="search" id="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ __('Name, Benutzername oder E-Mail') }}"></div>
            <button class="secondary"><x-icon name="search" />{{ __('Suchen') }}</button>
        </form>
        <table class="manage cards">
            <tr><th>{{ __('Name') }}</th><th>{{ __('Benutzername') }}</th><th>{{ __('Herkunft') }}</th><th>{{ __('Rechte') }}</th><th>{{ __('Abteilungen') }}</th><th>{{ __('Zuletzt angemeldet') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
            @forelse($users as $u)
                <tr @class(['inactive' => ! $u->active])>
                    <td class="lead" data-label="{{ __('Name') }}"><a href="{{ route('admin.users', ['edit' => $u->id]) }}#edit">{{ $u->name }}</a><small>{{ $u->department ?: __('ohne Abteilung') }}@if($u->email) · {{ $u->email }}@endif</small></td>
                    <td data-label="{{ __('Benutzername') }}"><code>{{ $u->username }}</code></td>
                    <td data-label="{{ __('Herkunft') }}">{{ $u->origin() }}
                        @if($u->hasTwoFactor()) <span class="badge done" title="{{ __('Zwei-Faktor eingerichtet') }}">2FA</span>@elseif(\App\Support\Mfa::isRequired($u)) <span class="badge open" title="{{ __('Zwei-Faktor ist Pflicht, aber noch nicht eingerichtet') }}">2FA !</span>@endif
                        @if($u->mustChangePassword()) <span class="badge open" title="{{ __('Muss bei der nächsten Anmeldung ein eigenes Passwort vergeben') }}">{{ __('Startpasswort') }}</span>@endif
                        @unless($u->active) <span class="badge cancelled">{{ __('gesperrt') }}</span>@endunless</td>
                    <td data-label="{{ __('Rechte') }}">
                        @if($u->is_admin)<span class="badge info">{{ __('Admin') }}</span> @endif
                        @if($u->is_hr)<span class="badge info">{{ __('HR') }}</span> @endif
                        @if($u->can_create && ! $u->is_hr)<span class="badge">{{ __('Vorgänge anlegen') }}</span> @endif
                        @if($u->is_auditor)<span class="badge">{{ __('Auditor') }}</span> @endif
                        @unless($u->is_admin || $u->is_hr || $u->can_create || $u->is_auditor)–@endunless
                    </td>
                    <td data-label="{{ __('Abteilungen') }}">{{ $u->roles->map(fn ($r) => $r->displayName())->join(', ') ?: '–' }}</td>
                    <td class="date" data-label="{{ __('Zuletzt angemeldet') }}">{{ $u->last_login_at?->format('d.m.Y H:i') ?? '–' }}</td>
                    <td class="actions">
                        <a class="btn secondary small" href="{{ route('admin.users', ['edit' => $u->id]) }}#edit">{{ __('Bearbeiten') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="hint">{{ __('Noch keine Konten.') }}</td></tr>
            @endforelse
        </table>
    </div>

    @if($editing)
        @php($u = $editing)
        <div class="panel notice" id="edit">
            <h2>{{ __('Konto bearbeiten') }}: {{ $u->name }} <span class="badge">{{ $u->origin() }}</span></h2>
            <form method="post" action="{{ route('admin.users.update', $u) }}">
                @csrf @method('PUT')
                @if($u->isLocal())
                    @include('admin.partials.user-fields', ['user' => $u, 'roles' => $roles, 'prefix' => 'edit'])
                    <label for="edit-password">{{ __('Neues Passwort (leer = unverändert, mindestens 8 Zeichen)') }}</label>
                    <input type="text" id="edit-password" name="password" value="" autocomplete="off" aria-describedby="edit-password-hint">
                    <p class="hint" id="edit-password-hint">
                        @if($u->id === (int) (session('ldap_user')['id'] ?? 0))
                            {{ __('Andere Anmeldungen mit Ihrem Konto enden, diese bleibt.') }}
                        @elseif(config('demo.enabled'))
                            {{ __('Laufende Anmeldungen mit diesem Konto enden.') }}
                        @else
                            {{ __('Laufende Anmeldungen mit diesem Konto enden. Bei der nächsten Anmeldung muss die Person ein eigenes Passwort vergeben.') }}
                        @endif
                    </p>
                @else
                    <p class="hint">{{ __('Name, E-Mail, Abteilung, Rechte und Rollen dieses Kontos kommen bei jeder Anmeldung aus dem Verzeichnis und lassen sich hier nicht ändern.') }}</p>
                    <input type="hidden" name="username" value="{{ $u->username }}"><input type="hidden" name="name" value="{{ $u->name }}">
                @endif
                @if($u->id !== (int) (session('ldap_user')['id'] ?? 0))
                    <label class="choice"><input type="checkbox" id="edit-active" name="active" value="1" @checked($u->active)> {{ __('Konto aktiv (ohne Haken: gesperrt, keine Anmeldung möglich)') }}</label>
                @else
                    <input type="hidden" name="active" value="1">
                @endif
                <div class="row">
                    <div class="medium">
                        <label for="edit-mfa-policy">{{ __('Zwei-Faktor-Anmeldung (Ausnahme für dieses Konto)') }}</label>
                        <select id="edit-mfa-policy" name="mfa_policy">
                            <option value="" @selected(! $u->mfa_policy)>{{ __('wie Gruppe') }} ({{ \App\Support\Mfa::label(\App\Support\Mfa::policy($u->replicate(['mfa_policy']))) }})</option>
                            @foreach(\App\Support\Mfa::LEVELS as $level => $levelLabel)
                                <option value="{{ $level }}" @selected($u->mfa_policy === $level)>{{ __($levelLabel) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="primary">{{ __('Speichern') }}</button>
                    <a class="btn secondary" href="{{ route('admin.users') }}">{{ __('Abbrechen') }}</a>
                </div>
            </form>
            <hr>
            <div class="actions-row">
                @if($u->isLocal() && $u->id !== (int) (session('ldap_user')['id'] ?? 0))
                    <form method="post" action="{{ route('admin.users.password', $u) }}" class="inline-form" onsubmit="return confirm(@js(__('Neues Startpasswort für :name vergeben? Laufende Anmeldungen dieses Kontos enden.', ['name' => $u->name])))">
                        @csrf <button class="secondary small">{{ __('Passwort zurücksetzen') }}</button>
                    </form>
                @endif
                @if($u->hasTwoFactor())
                    <form method="post" action="{{ route('admin.users.2fa', $u) }}" class="inline-form" onsubmit="return confirm(@js(__('Zwei-Faktor für :name zurücksetzen (z. B. Handy verloren)?', ['name' => $u->name])))">
                        @csrf @method('DELETE') <button class="secondary small">{{ __('Zwei-Faktor zurücksetzen') }}</button>
                    </form>
                @endif
                @if($u->id !== (int) (session('ldap_user')['id'] ?? 0))
                    <form method="post" action="{{ route('admin.users.destroy', $u) }}" class="inline-form" onsubmit="return confirm(@js(__('Konto :name wirklich löschen?', ['name' => $u->name])))">
                        @csrf @method('DELETE') <button class="danger small"><x-icon name="trash" />{{ __('Konto löschen') }}</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <div class="panel" id="new">
        <h2>{{ __('Eigenes Konto anlegen') }}</h2>
        <form method="post" action="{{ route('admin.users.store') }}">
            @csrf
            @include('admin.partials.user-fields', ['user' => null, 'roles' => $roles, 'prefix' => 'new'])
            <label for="new-password">{{ __('Passwort (leer = Startpasswort wird erzeugt und einmal angezeigt)') }}</label>
            <input type="text" id="new-password" name="password" value="" autocomplete="off" minlength="8" @unless(config('demo.enabled')) aria-describedby="new-password-hint" @endunless>
            @unless(config('demo.enabled'))
                <p class="hint" id="new-password-hint">{{ __('Bei der ersten Anmeldung muss die Person ein eigenes Passwort vergeben.') }}</p>
            @endunless
            <div class="form-actions"><button class="primary">{{ __('Konto anlegen') }}</button></div>
        </form>
    </div>
@endsection
