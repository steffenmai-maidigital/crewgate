{{-- Felder eines eigenen Kontos (anlegen und bearbeiten); $prefix macht die IDs je Formular eindeutig

     Fields of an own (local) account (create and edit); $prefix keeps the IDs unique per form --}}
@php($prefix = $prefix ?? 'user')
{{-- Letzte Eingaben nur im abgeschickten Formular zeigen (Anlegen und Bearbeiten stehen auf einer Seite)
     Show the last input only in the submitted form (create and edit are on one page) --}}
@php($again = old('form') === $prefix)
@php($in = fn (string $key) => $again ? old($key) : $user?->$key)
<input type="hidden" name="form" value="{{ $prefix }}">
<div class="row">
    <div><label for="{{ $prefix }}-username">{{ __('Benutzername') }}</label><input type="text" id="{{ $prefix }}-username" name="username" value="{{ $in('username') }}" required autocapitalize="none" spellcheck="false" placeholder="vorname.nachname"></div>
    <div><label for="{{ $prefix }}-name">{{ __('Name') }}</label><input type="text" id="{{ $prefix }}-name" name="name" value="{{ $in('name') }}" required placeholder="{{ __('Vorname Nachname') }}"></div>
</div>
<div class="row">
    <div><label for="{{ $prefix }}-email">{{ __('E-Mail') }}</label><input type="email" id="{{ $prefix }}-email" name="email" value="{{ $in('email') }}" placeholder="vorname.nachname@firma.local"></div>
    <div><label for="{{ $prefix }}-department">{{ __('Abteilung (als Vorgesetzter)') }}</label><input type="text" id="{{ $prefix }}-department" name="department" value="{{ $in('department') }}" placeholder="{{ __('z. B. Vertrieb') }}"></div>
</div>
<span class="group-label" id="{{ $prefix }}-rights-label">{{ __('Rechte') }}</span>
<div class="choice-list" role="group" aria-labelledby="{{ $prefix }}-rights-label">
    <label class="choice"><input type="checkbox" name="is_hr" value="1" @checked($in('is_hr'))> {{ __('HR: alle Vorgänge, Protokoll, Vorgänge anlegen') }}</label>
    <label class="choice"><input type="checkbox" name="can_create" value="1" @checked($in('can_create'))> {{ __('Vorgänge anlegen') }}</label>
    <label class="choice"><input type="checkbox" name="is_admin" value="1" @checked($in('is_admin'))> {{ __('Administrator') }}</label>
    <label class="choice"><input type="checkbox" name="is_auditor" value="1" @checked($in('is_auditor'))> {{ __('Auditor (Protokoll lesen und exportieren)') }}</label>
</div>
<span class="group-label" id="{{ $prefix }}-roles-label">{{ __('Abteilungen (Rollen im Workflow)') }}</span>
<div class="choice-list" role="group" aria-labelledby="{{ $prefix }}-roles-label">
    @foreach($roles as $r)
        <label class="choice"><input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked(in_array($r->id, $again ? array_map('intval', (array) old('roles', [])) : ($user?->roles->pluck('id')->all() ?? []), true))> {{ $r->displayName() }}</label>
    @endforeach
    @if($roles->isEmpty())<span class="hint">{{ __('Noch keine Rollen angelegt (Menü „Rollen“).') }}</span>@endif
</div>
