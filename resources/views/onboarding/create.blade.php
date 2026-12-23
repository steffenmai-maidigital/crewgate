@extends('layout')
@section('title', __('Neuen Vorgang anlegen'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Neuen Vorgang anlegen') }}</h1>
        <a class="btn secondary" href="{{ route('onboardings.import') }}"><x-icon name="upload" />{{ __('Mehrere per CSV anlegen') }}</a>
    </div>
    <form class="panel" method="post" action="{{ route('onboardings.store') }}">
        @csrf
        <fieldset class="form-section">
            <legend>{{ __('Person und Anlass') }}</legend>
            <div class="fields">
                <div class="field wide">
                    <label for="process">{{ __('Prozess') }}</label>
                    <select id="process" name="process">
                        @foreach($processes as $p)
                            <option value="{{ $p->key }}" @selected(old('process', 'onboarding') === $p->key)>{{ $p->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="first_name">{{ __('Vorname') }}</label>
                    <input type="text" id="first_name" name="first_name" @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror value="{{ old('first_name') }}" required autocomplete="off">@include('partials.field-error', ['name' => 'first_name', 'id' => 'first_name'])
                </div>
                <div class="field">
                    <label for="last_name">{{ __('Nachname') }}</label>
                    <input type="text" id="last_name" name="last_name" @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror value="{{ old('last_name') }}" required autocomplete="off">@include('partials.field-error', ['name' => 'last_name', 'id' => 'last_name'])
                </div>
                <div class="field">
                    <label for="start_date" data-datelabel data-onboarding="{{ __('Eintrittsdatum') }}" data-job-change="{{ __('Wechseldatum') }}" data-exit="{{ __('Austrittsdatum') }}" data-master-data-change="{{ __('Gültig ab') }}" data-default="{{ __('Datum') }}">{{ __('Eintrittsdatum') }}</label>
                    <input type="date" id="start_date" name="start_date" @error('start_date') aria-invalid="true" aria-describedby="start_date-error" @enderror value="{{ old('start_date') }}">@include('partials.field-error', ['name' => 'start_date', 'id' => 'start_date'])
                </div>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend>{{ __('Vorgesetzter') }}</legend>
            <div class="fields">
                <div class="field wide">
                    <label for="supervisor_username">{{ __('Vorgesetzter (Benutzername oder Name)') }}</label>
                    <div class="joined">
                        <input type="text" id="supervisor_username" name="supervisor_username" @error('supervisor_username') aria-invalid="true" @enderror value="{{ old('supervisor_username') }}" required autocapitalize="none" spellcheck="false" aria-describedby="lookup-result">
                        <button type="button" class="secondary" id="btn-lookup"><x-icon name="search" />{{ __('Suchen') }}</button>
                    </div>
                    @include('partials.field-error', ['name' => 'supervisor_username', 'id' => 'supervisor_username'])
                    <p class="hint" id="lookup-result" aria-live="polite">{{ __('Die Abteilung des Vorgesetzten kommt aus dem Verzeichnis bzw. aus seinem CrewGate-Konto – dort wird der Mitarbeiter arbeiten.') }}</p>
                </div>
            </div>
        </fieldset>

        @if($intakeFields->isNotEmpty())
            <fieldset class="form-section">
                <legend>{{ __('Angaben zur Stelle') }}</legend>
                <div class="fields">
                    @foreach($intakeFields as $field)
                        <div @class(['field', 'wide' => in_array($field->type, ['product', 'multiselect'], true)]) data-processes="{{ implode(',', $field->processes ?? array_keys(\App\Models\Onboarding::PROCESSES)) }}">
                            @include('partials.field-input', ['field' => $field])
                        </div>
                    @endforeach
                </div>
            </fieldset>
        @endif

        <fieldset class="form-section">
            <legend>{{ __('Fristen und Notizen') }}<small>{{ __('alles freiwillig') }}</small></legend>
            <div class="fields">
                <div class="field"><label for="supervisor_due_date">{{ __('Erledigen bis: Vorgesetzter (optional)') }}</label><input type="date" id="supervisor_due_date" name="supervisor_due_date" @error('supervisor_due_date') aria-invalid="true" aria-describedby="supervisor_due_date-error" @enderror value="{{ old('supervisor_due_date') }}">@include('partials.field-error', ['name' => 'supervisor_due_date', 'id' => 'supervisor_due_date'])</div>
                <div class="field"><label for="roles_due_date">{{ __('Erledigen bis: Abteilungen (optional)') }}</label><input type="date" id="roles_due_date" name="roles_due_date" @error('roles_due_date') aria-invalid="true" aria-describedby="roles_due_date-error" @enderror value="{{ old('roles_due_date') }}">@include('partials.field-error', ['name' => 'roles_due_date', 'id' => 'roles_due_date'])</div>
                <p class="hint wide">{{ __('Bei Erreichen der Frist geht automatisch eine Erinnerung mit den offenen Aufgaben an den Vorgesetzten. Erinnerungen an die Abteilungen lassen sich in den Einstellungen aktivieren.') }}</p>
                <div class="field wide"><label for="notes">{{ __('Notizen (optional)') }}</label><textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea></div>
            </div>
        </fieldset>

        <div class="form-actions">
            <button class="primary">{{ __('Vorgang anlegen') }}</button>
            <p class="hint">{{ __('Der Vorgesetzte bekommt eine E-Mail und pflegt dann die Angaben für die Abteilungen.') }}</p>
        </div>

        <script>
            // Felder je gewählter Prozessart ein-/ausblenden;
            // ausgeblendete Eingaben werden deaktiviert (nicht gesendet).
            // Show/hide fields depending on the selected process type;
            // hidden inputs are disabled (not submitted).
            (function () {
                const sel = document.getElementById('process');
                const dateLabel = document.querySelector('[data-datelabel]');
                function apply() {
                    document.querySelectorAll('[data-processes]').forEach(function (el) {
                        const ok = el.dataset.processes.split(',').includes(sel.value);
                        el.style.display = ok ? '' : 'none';
                        el.querySelectorAll('input, select, textarea').forEach(function (i) { i.disabled = !ok; });
                    });
                    if (dateLabel) dateLabel.textContent = dateLabel.getAttribute('data-' + sel.value.replace(/_/g, '-')) || dateLabel.getAttribute('data-default') || dateLabel.getAttribute('data-onboarding');
                }
                sel.addEventListener('change', apply);
                apply();
            })();
        </script>
    </form>

    <script>
        // Vorgesetzten im Verzeichnis und in den eigenen Konten suchen
        // Search the supervisor in the directory and the own accounts
        (function () {
            const text = @js([
                'short' => __('Bitte mindestens 2 Zeichen eingeben.'),
                'busy' => __('Suche …'),
                'failed' => __('Fehler bei der Suche.'),
                'found' => __('Gefunden:'),
                'department' => __('Abteilung:'),
                'none' => __('nicht gepflegt'),
                'offline' => __('Die Suche ist gerade nicht erreichbar.'),
            ]);
            document.getElementById('btn-lookup').addEventListener('click', async () => {
                const q = document.getElementById('supervisor_username').value.trim();
                const out = document.getElementById('lookup-result');
                if (q.length < 2) { out.textContent = text.short; return; }
                out.textContent = text.busy;
                try {
                    const res = await fetch(@js(route('ad.supervisor')) + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (!res.ok) { out.textContent = data.error || text.failed; return; }
                    out.textContent = text.found + ' ' + (data.name || data.username) + ' – ' + text.department + ' ' + (data.department || text.none);
                    if (data.username) document.getElementById('supervisor_username').value = data.username;
                } catch (e) {
                    out.textContent = text.offline;
                }
            });
        })();
    </script>
@endsection
