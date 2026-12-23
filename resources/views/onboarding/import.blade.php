@extends('layout')
@section('title', __('CSV-Import-Assistent'))
@section('content')
    <h1>{{ __('Mehrere Mitarbeiter per CSV anlegen') }}</h1>

    @php($hasRows = count($rows) > 0)
    @php($finished = !$hasRows && $total > 0)

    {{-- Fortschritt / Progress --}}
    @php($at = $finished ? 4 : ($hasRows ? 3 : 1))
    <ol class="route steps">
        @foreach([1 => __('Vorlage ausfüllen'), 2 => __('Hochladen'), 3 => __('Zeilen prüfen und anlegen')] as $n => $label)
            <li @class(['station', 'done' => $n < $at, 'current' => $n === $at || ($at === 1 && $n === 2)])><b class="station-name">{{ $label }}</b>
                @if($n === 3 && $total > 0)<span>{{ __(':a von :b angelegt', ['a' => $created, 'b' => $total]) }}@if($hasRows) · {{ __(':n offen', ['n' => count($rows)]) }}@endif</span>@endif</li>
        @endforeach
    </ol>

    @if(!$hasRows && !$finished)
        {{-- ===== Schritt 1: Vorlage & Anleitung / Step 1: template & instructions ===== --}}
        <div class="panel">
            <h2>{{ __('Schritt 1: Aktuelle Vorlage herunterladen') }}</h2>
            <p class="hint">{{ __('Bitte verwenden Sie immer die frisch heruntergeladene Vorlage – sie enthält die aktuellen Spalten und Beispiele passend zu Ihren Prozessarten.') }}</p>
            <p><a class="btn secondary" href="{{ route('onboardings.import.template') }}"><x-icon name="download" />{{ __('Vorlage herunterladen (CSV)') }}</a></p>
            <table class="manage cards">
                <tr><th style="width:190px">{{ __('Spalte') }}</th><th>{{ __('Bedeutung / Format') }}</th><th style="width:80px">{{ __('Pflicht') }}</th></tr>
                <tr><td data-label="{{ __('Spalte') }}"><code>vorname</code> / <code>nachname</code></td><td data-label="{{ __('Bedeutung / Format') }}">{{ __('Name des Mitarbeiters') }}</td><td data-label="{{ __('Pflicht') }}">{{ __('ja') }}</td></tr>
                <tr><td data-label="{{ __('Spalte') }}"><code>prozess</code></td><td data-label="{{ __('Bedeutung / Format') }}">{{ __('Schlüssel oder Name der Prozessart – verfügbar:') }} {{ $processes->map(fn($p) => $p->displayName() . ' (' . $p->key . ')')->implode(', ') }}. {{ __('Leer = Einstellung; in Schritt 3 änderbar.') }}</td><td data-label="{{ __('Pflicht') }}">{{ __('nein') }}</td></tr>
                <tr><td data-label="{{ __('Spalte') }}"><code>eintrittsdatum</code></td><td data-label="{{ __('Bedeutung / Format') }}">{{ __('TT.MM.JJJJ, TT.MM.JJ oder JJJJ-MM-TT (je nach Prozess: Eintritt, Wechsel, Austritt, Gültig ab)') }}</td><td data-label="{{ __('Pflicht') }}">{{ __('nein') }}</td></tr>
                <tr><td data-label="{{ __('Spalte') }}"><code>vorgesetzter</code></td><td data-label="{{ __('Bedeutung / Format') }}">{{ __('Anmeldename; kann leer bleiben und wird in Schritt 3 über die Suche gewählt') }}</td><td data-label="{{ __('Pflicht') }}">{{ __('nein') }}</td></tr>
                <tr><td data-label="{{ __('Spalte') }}"><code>frist_vorgesetzter</code> / <code>frist_abteilungen</code></td><td data-label="{{ __('Bedeutung / Format') }}">{{ __('Erledigungsdaten für die Erinnerungen (optional)') }}</td><td data-label="{{ __('Pflicht') }}">{{ __('nein') }}</td></tr>
                <tr><td data-label="{{ __('Spalte') }}"><code>notizen</code></td><td data-label="{{ __('Bedeutung / Format') }}">{{ __('Freitext für HR und Vorgesetzte') }}</td><td data-label="{{ __('Pflicht') }}">{{ __('nein') }}</td></tr>
            </table>
            <p class="hint">{{ __('Trennzeichen ; oder , werden erkannt, Umlaute aus Excel ebenfalls. Eine Zeile je Person. In Schritt 3 prüfen Sie jede Zeile, ergänzen die Angaben zur Stelle und legen die Vorgänge einzeln an – nichts wird ungeprüft angelegt.') }}</p>
        </div>

        {{-- ===== Schritt 2: Upload / Step 2: upload ===== --}}
        <div class="panel">
            <h2>{{ __('Schritt 2: Ausgefüllte CSV hochladen') }}</h2>
            <form method="post" action="{{ route('onboardings.import.upload') }}" enctype="multipart/form-data">
                @csrf
                <div class="search-bar">
                    <div><label for="import-csv">{{ __('CSV-Datei') }}</label><input type="file" id="import-csv" name="csv" accept=".csv,text/csv" required></div>
                    <button class="primary">{{ __('Einlesen & prüfen') }}</button>
                </div>
            </form>
        </div>
    @endif

    @if($finished)
        <div class="panel notice">
            <h2>{{ __('Fertig!') }}</h2>
            <p>{{ __('Alle Zeilen sind abgearbeitet: :n Vorgänge wurden angelegt. Die Vorgesetzten ergänzen jetzt die Angaben.', ['n' => $created]) }}</p>
            <div class="actions-row">
                <a class="btn" href="{{ route('dashboard') }}">{{ __('Zur Übersicht') }}</a>
                <form method="post" action="{{ route('onboardings.import.reset') }}">@csrf<button class="secondary">{{ __('Weitere Datei importieren') }}</button></form>
            </div>
        </div>
    @endif

    @if($hasRows)
        {{-- ===== Schritt 3: Zeilen abarbeiten / Step 3: work through the rows ===== --}}
        <div class="page-head">
            <p>{{ __('Je Zeile: Angaben korrigieren, Vorgesetzten über „Suchen“ bestätigen, dann „Vorgang anlegen“.') }}</p>
        </div>

        @foreach($rows as $key => $row)
            {{-- Nach einem Eingabefehler zeigt die betroffene Zeile, was eingegeben wurde
                 After an input error the row concerned shows what was entered --}}
            @php($again = (string) old('row_key') === (string) $key)
            @php($row = $again ? array_merge($row, collect(old())->only(['first_name', 'last_name', 'process', 'start_date', 'supervisor_username', 'supervisor_due_date', 'roles_due_date', 'notes'])->all()) : $row)
            <div class="panel">
                <h2>{{ __('Zeile :nr', ['nr' => $row['line']]) }}: {{ $row['first_name'] ?: '–' }} {{ $row['last_name'] ?: '' }}</h2>
                @if(!empty($row['hints']))
                    <div class="flash warn"><x-icon name="alert" /><div>
                        @foreach($row['hints'] as $hint)<p>{{ $hint }}</p>@endforeach
                    </div></div>
                @endif
                <form method="post" action="{{ route('onboardings.import.row') }}" id="row-form-{{ $key }}" class="js-row">
                    @csrf
                    <input type="hidden" name="row_key" value="{{ $key }}">
                    <div class="fields">
                        <div class="field"><label for="row-{{ $key }}-first">{{ __('Vorname') }}</label><input type="text" id="row-{{ $key }}-first" name="first_name" value="{{ $row['first_name'] }}" required></div>
                        <div class="field"><label for="row-{{ $key }}-last">{{ __('Nachname') }}</label><input type="text" id="row-{{ $key }}-last" name="last_name" value="{{ $row['last_name'] }}" required></div>
                        <div class="field">
                            <label for="row-{{ $key }}-process">{{ __('Prozess') }}</label>
                            <select id="row-{{ $key }}-process" name="process" class="js-process" required>
                                @if(!$row['process'])<option value="" selected disabled>{{ __('bitte wählen') }}</option>@endif
                                @foreach($processes as $p)
                                    <option value="{{ $p->key }}" @selected($row['process'] === $p->key)>{{ $p->displayName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field"><label for="row-{{ $key }}-date">{{ __('Datum') }}</label><input type="date" id="row-{{ $key }}-date" name="start_date" value="{{ $row['start_date'] }}"></div>
                        <div class="field wide">
                            <label for="row-{{ $key }}-supervisor">{{ __('Vorgesetzter (Benutzername oder Name)') }}</label>
                            <div class="joined">
                                <input type="text" id="row-{{ $key }}-supervisor" name="supervisor_username" class="js-supervisor" value="{{ $row['supervisor_username'] }}" required autocapitalize="none" spellcheck="false">
                                <button type="button" class="secondary js-lookup"><x-icon name="search" />{{ __('Suchen') }}</button>
                            </div>
                            <p class="hint js-lookup-result" aria-live="polite"></p>
                        </div>
                        @foreach($intakeFields as $field)
                            <div @class(['field', 'wide' => in_array($field->type, ['product', 'multiselect'], true)]) data-processes="{{ implode(',', $field->processes ?? array_keys(\App\Models\Onboarding::PROCESSES)) }}">
                                @include('partials.field-input', ['field' => $field, 'idPrefix' => 'row-' . $key . '-', 'useOld' => $again])
                            </div>
                        @endforeach
                        <div class="field"><label for="row-{{ $key }}-due-supervisor">{{ __('Erledigen bis: Vorgesetzter (optional)') }}</label><input type="date" id="row-{{ $key }}-due-supervisor" name="supervisor_due_date" value="{{ $row['supervisor_due_date'] }}"></div>
                        <div class="field"><label for="row-{{ $key }}-due-roles">{{ __('Erledigen bis: Abteilungen (optional)') }}</label><input type="date" id="row-{{ $key }}-due-roles" name="roles_due_date" value="{{ $row['roles_due_date'] }}"></div>
                        <div class="field wide"><label for="row-{{ $key }}-notes">{{ __('Notizen (optional)') }}</label><textarea id="row-{{ $key }}-notes" name="notes" rows="2">{{ $row['notes'] }}</textarea></div>
                    </div>
                </form>
                <div class="form-actions">
                    <button class="primary" form="row-form-{{ $key }}">{{ __('Vorgang anlegen') }}</button>
                    <form method="post" action="{{ route('onboardings.import.discard') }}" class="inline-form" onsubmit="return confirm(@js(__('Diese Zeile verwerfen?')))">
                        @csrf
                        <input type="hidden" name="row_key" value="{{ $key }}">
                        <button class="danger">{{ __('Zeile verwerfen') }}</button>
                    </form>
                </div>
            </div>
        @endforeach

        <form method="post" action="{{ route('onboardings.import.reset') }}" onsubmit="return confirm(@js(__('Import abbrechen? Noch nicht angelegte Zeilen gehen verloren.')))">
            @csrf<button class="danger">{{ __('Import abbrechen') }}</button>
        </form>

        <script>
            // Suche je Zeile im Verzeichnis und in den eigenen Konten (gleicher Endpunkt wie bei der Einzelanlage)
            // Search per row in the directory and the own accounts (same endpoint as for creating a single case)
            const lookupText = @js([
                'short' => __('Bitte mindestens 2 Zeichen eingeben.'),
                'busy' => __('Suche …'),
                'failed' => __('Fehler bei der Suche.'),
                'found' => __('Gefunden:'),
                'department' => __('Abteilung:'),
                'none' => __('nicht gepflegt'),
                'offline' => __('Die Suche ist gerade nicht erreichbar.'),
            ]);
            // Anlage-Felder je Zeile passend zum gewählten Prozess zeigen; ausgeblendete werden nicht gesendet
            // Show the intake fields per row matching the chosen process; hidden ones are not submitted
            document.querySelectorAll('.js-row').forEach(function (form) {
                const process = form.querySelector('.js-process');
                function apply() {
                    form.querySelectorAll('[data-processes]').forEach(function (el) {
                        const ok = el.dataset.processes.split(',').includes(process.value);
                        el.style.display = ok ? '' : 'none';
                        el.querySelectorAll('input, select, textarea').forEach(function (i) { i.disabled = !ok; });
                    });
                }
                process.addEventListener('change', apply);
                apply();
            });
            document.querySelectorAll('.js-lookup').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    const form = btn.closest('form');
                    const input = form.querySelector('.js-supervisor');
                    const out = form.querySelector('.js-lookup-result');
                    const q = input.value.trim();
                    if (q.length < 2) { out.textContent = lookupText.short; return; }
                    out.textContent = lookupText.busy;
                    try {
                        const res = await fetch(@js(route('ad.supervisor')) + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (!res.ok) { out.textContent = data.error || lookupText.failed; return; }
                        out.textContent = lookupText.found + ' ' + (data.name || data.username) + ' – ' + lookupText.department + ' ' + (data.department || lookupText.none);
                        if (data.username) input.value = data.username;
                    } catch (e) {
                        out.textContent = lookupText.offline;
                    }
                });
            });
        </script>
    @endif
@endsection
