@extends('layout')
@section('title', __('Prozesse'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Prozesse') }}</h1>
        <a class="btn secondary" href="#new"><x-icon name="plus" />{{ __('Prozess anlegen') }}</a>
        <p>{{ __('Hier legen Sie Prozessarten an, z. B. eine „Azubi-Übernahme“ mit verkürztem Workflow: Nicht ausgewählte Abteilungen werden weder benachrichtigt noch müssen sie quittieren; ihre Felder entfallen. Keine Auswahl = alle Abteilungen. Welche Felder je Prozess abgefragt werden, pflegen Sie zusätzlich unter „Felder“.') }}</p>
    </div>

    <div class="panel">
        <table class="manage cards">
            <tr><th class="narrow">{{ __('Reihenfolge') }}</th><th>{{ __('Name') }}</th><th>{{ __('Beteiligte Abteilungen') }}</th><th class="narrow">{{ __('Aktiv') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
            @foreach($processes as $p)
                {{-- Nach einem Eingabefehler bleibt in der betroffenen Zeile stehen, was eingegeben wurde
                         After an input error the row concerned keeps what was entered --}}
                @php($again = old('row') === 'process-' . $p->id)
                @php($in = fn (string $key, $stored) => $again ? old($key) : $stored)
                <tr>
                    <form method="post" action="{{ route('processes.update', $p) }}">
                        @csrf
                        <input type="hidden" name="row" value="process-{{ $p->id }}">
                        <td data-label="{{ __('Reihenfolge') }}"><input type="number" name="sort_order" value="{{ $in('sort_order', $p->sort_order) }}" aria-label="{{ __('Reihenfolge') }}"></td>
                        <td class="wide" data-label="{{ __('Name') }}">
                            <input type="text" name="name" value="{{ $in('name', $p->name) }}" required aria-label="{{ __('Name') }}">
                            <input type="text" name="name_en" value="{{ $in('name_en', $p->name_en) }}" placeholder="{{ __('Name (EN, optional)') }}" aria-label="{{ __('Name (EN, optional)') }}">
                            @if($p->is_system)<span class="hint">{{ __('eingebaut') }} · <code>{{ $p->key }}</code></span>@else<span class="hint"><code>{{ $p->key }}</code></span>@endif
                        </td>
                        <td class="wide" data-label="{{ __('Beteiligte Abteilungen') }}">
                            <div class="proc-checks" role="group" aria-label="{{ __('Beteiligte Abteilungen') }}">
                                @foreach($roles as $r)
                                    <label class="choice"><input type="checkbox" name="role_ids[]" value="{{ $r->id }}" @checked($again ? in_array((string) $r->id, (array) old('role_ids', []), true) : (in_array($r->id, array_map('intval', $p->role_ids ?? [])) || ($p->role_ids ?? []) === []))> {{ $r->displayName() }}</label>
                                @endforeach
                            </div>
                        </td>
                        <td data-label="{{ __('Aktiv') }}"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($in('active', $p->active)) aria-label="{{ __('Aktiv') }}"></td>
                        <td class="actions">
                            <button class="secondary small">{{ __('Speichern') }}</button>
                    </form>
                    @unless($p->is_system)
                        <form method="post" action="{{ route('processes.destroy', $p) }}" class="inline-form" onsubmit="return confirm(@js(__('Prozess „:name“ wirklich löschen?', ['name' => $p->name])))">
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
        <h2>{{ __('Prozess anlegen') }}</h2>
        @php($newAgain = old('row') === 'process-new')
        <form method="post" action="{{ route('processes.store') }}">
            @csrf
            <input type="hidden" name="row" value="process-new">
            <div class="row">
                <div><label for="process-new-name">{{ __('Name') }}</label><input type="text" id="process-new-name" name="name" value="{{ $newAgain ? old('name') : '' }}" required placeholder="Azubi-Übernahme"></div>
                <div><label for="process-new-name-en">{{ __('Name (EN, optional)') }}</label><input type="text" id="process-new-name-en" name="name_en" value="{{ $newAgain ? old('name_en') : '' }}" placeholder="Apprentice takeover"></div>
                <div class="short"><label for="process-new-order">{{ __('Reihenfolge') }}</label><input type="number" id="process-new-order" name="sort_order" value="{{ $newAgain ? old('sort_order') : 10 }}"></div>
            </div>
            <span class="group-label" id="process-new-roles">{{ __('Beteiligte Abteilungen') }}</span>
            <div class="proc-checks" role="group" aria-labelledby="process-new-roles">
                @foreach($roles as $r)
                    <label class="choice"><input type="checkbox" name="role_ids[]" value="{{ $r->id }}" @checked($newAgain && in_array((string) $r->id, (array) old('role_ids', []), true))> {{ $r->displayName() }}</label>
                @endforeach
            </div>
            <p class="hint">{{ __('Keine Auswahl = alle Abteilungen') }}</p>
            <div class="form-actions"><button class="primary">{{ __('Anlegen') }}</button></div>
        </form>
    </div>
@endsection
