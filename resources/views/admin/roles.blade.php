@extends('layout')
@section('title', __('Rollen'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Rollen (Abteilungen)') }}</h1>
        <div class="actions-row">
            @if($directory)
                <form method="post" action="{{ route('admin.roles.sync') }}" class="inline-form">
                    @csrf
                    <button class="secondary"><x-icon name="refresh" />{{ __('Gruppen aus dem Verzeichnis einlesen') }}</button>
                </form>
            @endif
            <a class="btn secondary" href="#new"><x-icon name="plus" />{{ __('Neue Rolle') }}</a>
        </div>
        @if($directory)
            <p>{{ __('Legt für jede Gruppe unterhalb der Suchbasis eine Rolle an (Filter in den Einstellungen). Neue Rollen sind zunächst nicht im Workflow aktiv.') }}</p>
        @else
            <p>{{ __('Ohne Verzeichnis legen Sie Rollen unten von Hand an und ordnen eigene Konten unter „Benutzer“ ihren Abteilungen zu.') }}</p>
        @endif
    </div>

    <details class="panel fold">
        <summary><x-icon name="chevron-right" />{{ __('Wer sieht welche Angaben?') }}</summary>
        <p>{{ __('„Sieht Daten von“: Die Mitglieder einer Rolle sehen in Vorgängen immer die eigenen Felder – hier lässt sich zusätzlich freigeben, welche Daten anderer Rollen sie sehen (z. B. IT sieht die Angaben der HR-Anlage). Mehrfachauswahl mit Strg/Cmd. HR, Admins und Vorgesetzte sehen immer alles.') }}</p>
    </details>

    <div class="panel">
        <table class="manage cards roles">
            <tr><th>{{ __('Reihenfolge') }}</th><th>{{ __('Name') }}</th><th>{{ __('Gruppe im Verzeichnis (DN oder Name)') }}</th><th>{{ __('Zentrale E-Mail') }}</th><th>{{ __('Sieht Daten von') }}</th><th>{{ __('Im Workflow') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
            @foreach($roles as $role)
                {{-- Nach einem Eingabefehler bleibt in der betroffenen Zeile stehen, was eingegeben wurde
                     After an input error the row concerned keeps what was entered --}}
                @php($again = old('row') === 'role-' . $role->id)
                @php($in = fn (string $key) => $again ? old($key) : $role->$key)
                <tr>
                    <form method="post" action="{{ route('admin.roles.update', $role) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="row" value="role-{{ $role->id }}">
                        <td class="narrow" data-label="{{ __('Reihenfolge') }}"><input type="number" name="sort_order" value="{{ $in('sort_order') }}" min="0" aria-label="{{ __('Reihenfolge') }}"></td>
                        <td data-label="{{ __('Name') }}">
                            <input type="text" name="name" value="{{ $in('name') }}" aria-label="{{ __('Name') }}">
                            <input type="text" name="name_en" value="{{ $in('name_en') }}" placeholder="{{ __('Name (EN, optional)') }}" aria-label="{{ __('Name (EN, optional)') }}">
                        </td>
                        <td class="wide" data-label="{{ __('Gruppe im Verzeichnis (DN oder Name)') }}"><input type="text" name="ad_group_dn" value="{{ $in('ad_group_dn') }}" placeholder="CN=IT,OU=Gruppen,DC=firma,DC=local" aria-label="{{ __('Gruppe im Verzeichnis (DN oder Name)') }}" @if($again && $errors->has('ad_group_dn')) aria-invalid="true" aria-describedby="role-{{ $role->id }}-group-error" @endif>
                            @if($again)@include('partials.field-error', ['name' => 'ad_group_dn', 'id' => 'role-' . $role->id . '-group'])@endif</td>
                        <td data-label="{{ __('Zentrale E-Mail') }}"><input type="email" name="central_email" value="{{ $in('central_email') }}" placeholder="it-onboarding@firma.local" aria-label="{{ __('Zentrale E-Mail') }}" @if($again && $errors->has('central_email')) aria-invalid="true" aria-describedby="role-{{ $role->id }}-mail-error" @endif>
                            @if($again)@include('partials.field-error', ['name' => 'central_email', 'id' => 'role-' . $role->id . '-mail'])@endif</td>
                        <td data-label="{{ __('Sieht Daten von') }}">
                            <select name="visible_role_ids[]" multiple size="3" title="{{ __('Mehrfachauswahl mit Strg/Cmd. Eigene Felder sieht die Rolle immer.') }}" aria-label="{{ __('Sieht Daten von') }}">
                                @foreach($roles->where('id', '!=', $role->id) as $other)
                                    <option value="{{ $other->id }}" @selected(in_array($other->id, $in('visible_role_ids') ?? []))>{{ $other->displayName() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="narrow" data-label="{{ __('Im Workflow') }}">
                            @if($role->is_intake)
                                <span class="badge info" title="{{ __('Felder erscheinen beim Anlegen eines Vorgangs') }}">{{ __('Anlage') }}</span>
                            @else
                                <input type="checkbox" name="in_workflow" value="1" @checked($in('in_workflow')) aria-label="{{ __('Im Workflow') }}">
                            @endif
                        </td>
                        <td class="actions">
                            <button class="secondary small">{{ __('Speichern') }}</button>
                    </form>
                    @unless($role->is_intake)
                    <form method="post" action="{{ route('admin.roles.destroy', $role) }}" class="inline-form" onsubmit="return confirm(@js(__('Rolle „:name“ wirklich löschen? Mit ihr verschwinden :f Felder, :a Angaben und :q Quittierungen, auch in laufenden Vorgängen. Sollen sie bleiben, nehmen Sie die Rolle nur aus dem Workflow.', ['name' => $role->name, 'f' => $usage[$role->id]['Felder'], 'a' => $usage[$role->id]['Angaben'], 'q' => $usage[$role->id]['Quittierungen']])))">
                        @csrf @method('DELETE')
                        <button class="quiet danger small" title="{{ __('Löschen') }}"><x-icon name="trash" /><span class="sr-only">{{ __('Löschen') }}</span></button>
                    </form>
                    @endunless
                        </td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="panel" id="new">
        <h2>{{ __('Rolle manuell anlegen') }}</h2>
        @php($newAgain = old('row') === 'role-new')
        @php($new = fn (string $key) => $newAgain ? old($key) : null)
        <form method="post" action="{{ route('admin.roles.store') }}">
            @csrf
            <input type="hidden" name="row" value="role-new">
            <div class="row">
                <div><label for="role-new-name">{{ __('Name') }}</label><input type="text" id="role-new-name" name="name" value="{{ $new('name') }}" required></div>
                <div><label for="role-new-name-en">{{ __('Name (EN, optional)') }}</label><input type="text" id="role-new-name-en" name="name_en" value="{{ $new('name_en') }}" placeholder="Purchasing"></div>
                <div class="long"><label for="role-new-group">{{ __('Gruppe im Verzeichnis (DN oder Name)') }}</label><input type="text" id="role-new-group" name="ad_group_dn" value="{{ $new('ad_group_dn') }}" @if($newAgain && $errors->has('ad_group_dn')) aria-invalid="true" aria-describedby="role-new-group-error" @endif>@if($newAgain)@include('partials.field-error', ['name' => 'ad_group_dn', 'id' => 'role-new-group'])@endif</div>
                <div><label for="role-new-mail">{{ __('Zentrale E-Mail') }}</label><input type="email" id="role-new-mail" name="central_email" value="{{ $new('central_email') }}" @if($newAgain && $errors->has('central_email')) aria-invalid="true" aria-describedby="role-new-mail-error" @endif>@if($newAgain)@include('partials.field-error', ['name' => 'central_email', 'id' => 'role-new-mail'])@endif</div>
                <div class="short"><label for="role-new-order">{{ __('Reihenfolge') }}</label><input type="number" id="role-new-order" name="sort_order" value="{{ $new('sort_order') ?? ($roles->max('sort_order') ?? 0) + 1 }}" min="0"></div>
            </div>
            <p class="hint">{{ __('Ein Gruppenname wird beim Speichern zum vollständigen DN aufgelöst. Gibt es den Namen mehrfach im Verzeichnis, bitte den DN eintragen.') }}</p>
            <label class="choice"><input type="checkbox" name="in_workflow" value="1" @checked(! $newAgain || old('in_workflow'))> {{ __('Im Workflow aktiv') }}</label>
            <div class="form-actions"><button class="primary">{{ __('Rolle anlegen') }}</button></div>
        </form>
    </div>
@endsection
