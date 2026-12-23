@extends('layout')
@section('title', __('Felder'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Felder') }}</h1>
        @if($role)<a class="btn secondary" href="#new"><x-icon name="plus" />{{ __('Neues Feld') }}</a>@endif
        <p>{{ __('Welche Angaben eine Abteilung je Vorgang braucht: Auswahl, Freitext, Datum, Haken oder Produkte.') }}</p>
    </div>

    <nav class="tabs" aria-label="{{ __('Rolle (Abteilung)') }}">
        @foreach($roles as $r)
            <a href="{{ route('admin.fields', ['role' => $r->id]) }}" @if($role && $role->id === $r->id) aria-current="page" @endif>{{ $r->displayName() }}</a>
        @endforeach
    </nav>

    @if($role)
        <div class="panel">
            <h2>{{ __('Felder für „:name“', ['name' => $role->displayName()]) }}</h2>
            <table class="manage cards">
                <tr><th>{{ __('Reihenfolge') }}</th><th>{{ __('Bezeichnung') }}</th><th>{{ __('Typ') }}</th><th>{{ __('Optionen / Regex') }}</th><th>{{ __('Pflicht') }}</th><th>{{ __('Aktiv') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
                @forelse($fields as $field)
                    {{-- Nach einem Eingabefehler bleibt in der betroffenen Zeile stehen, was eingegeben wurde
                         After an input error the row concerned keeps what was entered --}}
                    @php($again = old('row') === 'field-' . $field->id)
                    @php($in = fn (string $key, $stored) => $again ? old($key) : $stored)
                    <tr>
                        <form method="post" action="{{ route('admin.fields.update', $field) }}">
                            @csrf @method('PUT')
                        <input type="hidden" name="row" value="field-{{ $field->id }}">
                            <input type="hidden" name="role_id" value="{{ $role->id }}">
                            <input type="hidden" name="type" value="{{ $field->type }}">
                            <td class="narrow" data-label="{{ __('Reihenfolge') }}"><input type="number" name="sort_order" value="{{ $in('sort_order', $field->sort_order) }}" min="0" aria-label="{{ __('Reihenfolge') }}"></td>
                            <td class="wide" data-label="{{ __('Bezeichnung') }}">
                                <input type="text" name="label" value="{{ $in('label', $field->label) }}" aria-label="{{ __('Bezeichnung') }}">
                                <input type="text" name="label_en" value="{{ $in('label_en', $field->label_en) }}" placeholder="{{ __('Bezeichnung (EN, optional)') }}" aria-label="{{ __('Bezeichnung (EN, optional)') }}">
                                <div class="proc-checks" role="group" aria-label="{{ __('Prozesse') }}">
                                    @foreach(\App\Models\Process::orderBy('sort_order')->get() as $proc)
                                        <label class="choice"><input type="checkbox" name="processes[]" value="{{ $proc->key }}" @checked(in_array($proc->key, (array) $in('processes', $field->processes ?? array_keys(\App\Models\Onboarding::PROCESSES)), true))> {{ $proc->displayName() }}</label>
                                    @endforeach
                                </div>
                                @if($role->is_intake)
                                    <select name="fill_stage" aria-label="{{ __('Ausfüllen bei') }}">
                                        <option value="intake" @selected(($in('fill_stage', $field->fill_stage) ?? 'intake') === 'intake')>{{ __('Ausfüllen: HR bei der Anlage') }}</option>
                                        <option value="preparation" @selected($in('fill_stage', $field->fill_stage) === 'preparation')>{{ __('Ausfüllen: Vorgesetzter in der Vorbereitung') }}</option>
                                    </select>
                                    <label class="choice"><input type="checkbox" name="visible_to_all" value="1" @checked($in('visible_to_all', $field->visible_to_all))> {{ __('Für alle Abteilungen sichtbar') }}</label>
                                @endif
                            </td>
                            <td data-label="{{ __('Typ') }}">{{ __(\App\Models\CustomField::TYPES[$field->type] ?? $field->type) }}</td>
                            <td data-label="{{ __('Optionen / Regex') }}">
                                @if(in_array($field->type, ['select', 'multiselect']))
                                    <textarea name="options_raw" rows="2" placeholder="{{ __('eine Option pro Zeile') }}" aria-label="{{ __('Optionen (eine pro Zeile)') }}">{{ $in('options_raw', implode("\n", $field->options ?? [])) }}</textarea>
                                @elseif($field->type === 'text')
                                    <input type="text" name="regex" value="{{ $in('regex', $field->regex) }}" @if($again && $errors->has('regex')) aria-invalid="true" @endif placeholder="^[A-Z]{2}\d{4}$" aria-label="{{ __('Regulärer Ausdruck (optional, ohne Delimiter)') }}">
                                    <input type="text" name="regex_hint" value="{{ $in('regex_hint', $field->regex_hint) }}" placeholder="{{ __('Hinweistext bei Fehleingabe') }}" aria-label="{{ __('Hinweistext bei Fehleingabe') }}">
                                @elseif($field->type === 'product')
                                    <span class="hint">{{ __('Produkte im Menü „Produkte“ pflegen') }}</span>
                                @else
                                    <span class="hint">–</span>
                                @endif
                            </td>
                            <td class="narrow" data-label="{{ __('Pflicht') }}"><input type="checkbox" name="required" value="1" @checked($in('required', $field->required)) aria-label="{{ __('Pflicht') }}"></td>
                            <td class="narrow" data-label="{{ __('Aktiv') }}"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($in('active', $field->active)) aria-label="{{ __('Aktiv') }}"></td>
                            <td class="actions">
                                <button class="secondary small">{{ __('Speichern') }}</button>
                        </form>
                        <form method="post" action="{{ route('admin.fields.destroy', $field) }}" class="inline-form" onsubmit="return confirm(@js(__('Feld „:name“ wirklich löschen? Mit ihm verschwinden :n Angaben in Vorgängen. Sollen sie bleiben, schalten Sie das Feld nur auf nicht aktiv.', ['name' => $field->label, 'n' => $field->values_count])))">
                            @csrf @method('DELETE')
                            <button class="quiet danger small" title="{{ __('Löschen') }}"><x-icon name="trash" /><span class="sr-only">{{ __('Löschen') }}</span></button>
                        </form>
                            </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="hint">{{ __('Für diese Rolle sind noch keine Felder angelegt.') }}</td></tr>
                @endforelse
            </table>
        </div>

        <div class="panel" id="new">
            <h2>{{ __('Neues Feld für „:name“', ['name' => $role->displayName()]) }}</h2>
            @php($newAgain = old('row') === 'field-new')
            @php($new = fn (string $key) => $newAgain ? old($key) : null)
            <form method="post" action="{{ route('admin.fields.store') }}">
                @csrf
                <input type="hidden" name="row" value="field-new">
                <input type="hidden" name="role_id" value="{{ $role->id }}">
                <div class="row">
                    <div><label for="field-new-label">{{ __('Bezeichnung') }}</label><input type="text" id="field-new-label" name="label" value="{{ $new('label') }}" required></div>
                <div><label for="field-new-label-en">{{ __('Bezeichnung (EN, optional)') }}</label><input type="text" id="field-new-label-en" name="label_en" value="{{ $new('label_en') }}" placeholder="Desk selection"></div>
                <div>
                    <span class="group-label" id="field-new-processes">{{ __('Prozesse') }}</span>
                    <div class="proc-checks" role="group" aria-labelledby="field-new-processes">
                        @foreach(\App\Models\Process::orderBy('sort_order')->get() as $proc)
                            <label class="choice"><input type="checkbox" name="processes[]" value="{{ $proc->key }}" @checked($newAgain ? in_array($proc->key, (array) old('processes', []), true) : $proc->is_system)> {{ $proc->displayName() }}</label>
                        @endforeach
                    </div>
                </div>
                @if($role->is_intake)
                    <div>
                        <label for="field-new-stage">{{ __('Ausfüllen bei') }}</label>
                        <select id="field-new-stage" name="fill_stage">
                            <option value="intake">{{ __('Anlage durch HR') }}</option>
                            <option value="preparation" @selected($new('fill_stage') === 'preparation')>{{ __('Vorbereitung durch den Vorgesetzten') }}</option>
                        </select>
                    </div>
                    <div><span class="group-label" aria-hidden="true">&nbsp;</span><label class="choice"><input type="checkbox" name="visible_to_all" value="1" @checked($new('visible_to_all'))> {{ __('Für alle Abteilungen sichtbar') }}</label></div>
                @endif
                    <div class="short">
                        <label for="new-type">{{ __('Typ') }}</label>
                        <select name="type" id="new-type">
                            @foreach(\App\Models\CustomField::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected($new('type') === $key)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="short"><label for="field-new-order">{{ __('Reihenfolge') }}</label><input type="number" id="field-new-order" name="sort_order" value="{{ $new('sort_order') ?? ($fields->max('sort_order') ?? 0) + 1 }}" min="0"></div>
                </div>
                <div id="new-select">
                    <label for="field-new-options">{{ __('Optionen (eine pro Zeile)') }}</label>
                    <textarea id="field-new-options" name="options_raw" rows="3" placeholder="Notebook&#10;Desktop&#10;Thin Client">{{ $new('options_raw') }}</textarea>
                </div>
                <p class="hint" id="new-product-hint" style="display:none">{{ __('Die auswählbaren Produkte werden im Menü „Produkte“ gepflegt (inkl. Preis, Bild, Artikel- und Herstellernummer).') }}</p>
                <div id="new-text" style="display:none">
                    <label for="field-new-regex">{{ __('Regulärer Ausdruck (optional, ohne Delimiter)') }}</label>
                    <input type="text" id="field-new-regex" name="regex" value="{{ $new('regex') }}" @if($newAgain && $errors->has('regex')) aria-invalid="true" @endif placeholder="^\+49[0-9 ]{6,}$">
                    <label for="field-new-regex-hint">{{ __('Hinweistext bei Fehleingabe') }}</label>
                    <input type="text" id="field-new-regex-hint" name="regex_hint" value="{{ $new('regex_hint') }}" placeholder="{{ __('Bitte Telefonnummer im Format +49 … eingeben') }}">
                </div>
                <label class="choice"><input type="checkbox" name="required" value="1" @checked($new('required'))> {{ __('Pflichtfeld') }}</label>
                <label class="choice"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(! $newAgain || old('active'))> {{ __('Aktiv') }}</label>
                <div class="form-actions"><button class="primary">{{ __('Feld anlegen') }}</button></div>
            </form>
        </div>

        <script>
            document.getElementById('new-type').addEventListener('change', function () {
                document.getElementById('new-select').style.display = (this.value === 'select' || this.value === 'multiselect') ? '' : 'none';
                document.getElementById('new-text').style.display = this.value === 'text' ? '' : 'none';
                document.getElementById('new-product-hint').style.display = this.value === 'product' ? '' : 'none';
            });
            document.getElementById('new-type').dispatchEvent(new Event('change'));
        </script>
    @endif
@endsection
