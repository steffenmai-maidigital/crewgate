@extends('layout')
@section('title', $onboarding->fullName())
@section('content')
    @php
        $isHr = (bool) ($user['is_hr'] ?? false);
        $running = ! in_array($onboarding->status, ['done', 'cancelled'], true);
        $dateLabel = match ($onboarding->process) {
            \App\Models\Process::ONBOARDING, null => __('Eintrittsdatum'),
            \App\Models\Process::JOB_CHANGE => __('Wechseldatum'),
            \App\Models\Process::EXIT => __('Austrittsdatum'),
            \App\Models\Process::MASTER_DATA_CHANGE => __('Gültig ab'),
            default => __('Datum'),
        };
    @endphp

    <div class="page-head case-head">
        <h1>{{ $onboarding->fullName() }}</h1>
        <span class="badge {{ $onboarding->statusBadge() }} case-status">{{ $onboarding->status === 'done' ? __('abgeschlossen') . ' ' . $onboarding->completed_at?->format('d.m.Y') : $onboarding->statusLabel() }}</span>
        @if(($onboarding->daysLeft() ?? 0) < 0)<x-due :case="$onboarding" />@endif
    </div>
    <dl class="facts">
        <div><dt>{{ __('Prozess') }}</dt><dd>{{ $onboarding->processLabel() }}</dd></div>
        <div><dt>{{ $dateLabel }}</dt><dd class="num">{{ $onboarding->start_date?->format('d.m.Y') ?? '–' }}</dd></div>
        <div><dt>{{ __('Abteilung') }}</dt><dd>{{ $onboarding->department ?? __('nicht gepflegt') }}</dd></div>
        <div><dt>{{ __('Vorgesetzter') }}</dt><dd>{{ $onboarding->supervisor_name ?? $onboarding->supervisor_username }}</dd></div>
        @if($onboarding->supervisor_due_date)<div><dt>{{ __('Frist Vorgesetzter') }}</dt><dd class="num">{{ $onboarding->supervisor_due_date->format('d.m.Y') }}</dd></div>@endif
        @if($onboarding->roles_due_date)<div><dt>{{ __('Frist Abteilungen') }}</dt><dd class="num">{{ $onboarding->roles_due_date->format('d.m.Y') }}</dd></div>@endif
        @if($onboarding->notes && ! $headerOnly)<div class="wide"><dt>{{ __('Notizen') }}</dt><dd>{{ $onboarding->notes }}</dd></div>@endif
    </dl>

    <div class="case">
        {{-- ===== Was jetzt zu tun ist / What to do now ===== --}}
        <div class="case-task">
            @if($onboarding->status === 'draft' && $draftRoles->isNotEmpty())
                {{-- HR vertritt nur: eingeklappt, solange der Vorgesetzte dran ist
                     HR only stands in: folded as long as it is the supervisor's turn --}}
                @php($standIn = $isHr && ! $isSupervisor)
                <{{ $standIn ? 'details' : 'section' }} class="panel {{ $standIn ? 'fold' : '' }}" @if($standIn && $errors->any()) open @endif>
                    @if($standIn)
                        <summary><x-icon name="chevron-right" />{{ __('Angaben selbst pflegen') }}</summary>
                        <p class="hint">{{ __('Der Vorgesetzte pflegt die Angaben. Muss es schnell gehen, können Sie sie auch selbst ausfüllen und absenden.') }}</p>
                    @else
                        <h2>{{ __('Angaben für die Abteilungen pflegen') }}</h2>
                        <p class="hint">{{ __('Jede Abteilung sieht, was sie vorbereiten soll. Zwischenspeichern geht jederzeit, auch mit Lücken.') }}</p>
                    @endif
                    <form method="post" action="{{ route('onboardings.draft', $onboarding) }}" id="draft-form">
                        @csrf
                        @foreach($draftRoles as $draftRole)
                            <fieldset class="form-section">
                                <legend>{{ $draftRole->displayName() }}</legend>
                                <div class="fields">
                                    @forelse($draftRole->fields as $field)
                                        <div @class(['field', 'wide' => in_array($field->type, ['product', 'multiselect'], true)])>@include('partials.field-input', ['field' => $field, 'prefill' => $prefill])</div>
                                    @empty
                                        <p class="hint">{{ __('Für diese Abteilung sind keine Felder konfiguriert.') }}</p>
                                    @endforelse
                                </div>
                            </fieldset>
                        @endforeach
                        <div class="form-actions">
                            {{-- ohne Pflichtprüfung des Browsers: Ein Zwischenstand darf Lücken haben
                                 without the browser's required check: a draft may have gaps --}}
                            <button class="secondary" formnovalidate>{{ __('Zwischenspeichern') }}</button>
                            <button class="primary" formaction="{{ route('onboardings.submit', $onboarding) }}" onclick="return confirm(@js(__('Vorgang jetzt absenden? Danach werden alle Abteilungen per E-Mail benachrichtigt.')))"><x-icon name="send" />{{ __('An die Abteilungen absenden') }}</button>
                            <p class="hint">{{ __('Erst beim Absenden bekommen alle Abteilungen gleichzeitig eine E-Mail; danach quittiert jede für sich den Erhalt.') }}</p>
                        </div>
                    </form>
                </{{ $standIn ? 'details' : 'section' }}>
            @elseif($onboarding->status === 'draft')
                <section class="panel notice">
                    <p>{{ __('Dieser Vorgang befindet sich in Vorbereitung – der Vorgesetzte pflegt aktuell die Angaben. Die Abteilungen werden nach dem Absenden benachrichtigt.') }}</p>
                </section>
            @endif

            @if($onboarding->status === 'review')
                <section class="panel notice">
                    <h2>{{ __('Alle Abteilungen haben quittiert') }}</h2>
                    @if($isHr)
                        <p>{{ __('Sie können den Vorgang jetzt abschließen. Danach beginnt die Aufbewahrungsfrist.') }}</p>
                        <form method="post" action="{{ route('onboardings.close', $onboarding) }}" onsubmit="return confirm(@js(__('Vorgang abschließen? Danach beginnt die Aufbewahrungsfrist.')))">
                            @csrf
                            <button class="primary"><x-icon name="check" />{{ __('Vorgang abschließen') }}</button>
                        </form>
                    @else
                        <p>{{ __('Der Vorgang wartet auf den Abschluss durch HR.') }}</p>
                    @endif
                </section>
            @endif

            @foreach($actionRoles as $actionRole)
                <section class="panel">
                    <h2>{{ __('Erhalt quittieren') }}: {{ $actionRole->displayName() }}</h2>
                    <p class="hint">{{ __('Prüfen bzw. ergänzen Sie die Angaben Ihrer Abteilung und bestätigen Sie den Erhalt.') }}</p>
                    <form method="post" action="{{ route('onboardings.complete', [$onboarding, $actionRole]) }}">
                        @csrf
                        <div class="fields">
                            @forelse($actionRole->fields as $field)
                                <div @class(['field', 'wide' => in_array($field->type, ['product', 'multiselect'], true)])>@include('partials.field-input', ['field' => $field, 'prefill' => $prefill])</div>
                            @empty
                                <p class="hint wide">{{ __('Für diese Rolle sind keine Felder konfiguriert – der Erhalt kann direkt quittiert werden.') }}</p>
                            @endforelse
                        </div>
                        <div class="form-actions"><button class="primary"><x-icon name="check" />{{ __('Speichern & Erhalt quittieren') }}</button></div>
                    </form>
                </section>
            @endforeach

            @if($headerOnly)
                <section class="panel notice">
                    <p>{{ __('Sie sehen die Kopfdaten, weil der Vorgang Ihre Abteilung betrifft. Die Angaben sehen der eingetragene Vorgesetzte, HR und die beteiligten Abteilungen.') }}</p>
                </section>
            @endif
        </div>

        @include('partials.slip')

        <div class="case-data">
            @if($visibleValues->isNotEmpty())
                <section class="panel">
                    <h2>{{ __('Bisher erfasste Daten') }}</h2>
                    <table class="data">
                        <thead><tr><th>{{ __('Feld') }}</th><th>{{ __('Wert') }}</th><th>{{ __('Ausgefüllt von') }}</th></tr></thead>
                        @foreach($visibleValues->sortBy(fn($v) => [$v->field?->role?->sort_order, $v->field?->sort_order])->groupBy(fn ($v) => $v->field?->role?->displayName() ?? '–') as $department => $values)
                            <tbody>
                                {{-- Hat eine Person alles eingetragen, steht sie einmal in der Überschrift
                                     If one person entered everything, they appear once in the heading --}}
                                @php($people = $values->pluck('filled_by')->unique())
                                <tr class="group"><th colspan="2" scope="rowgroup">{{ $department }}</th><th class="by">{{ $people->count() === 1 ? $people->first() : '' }}</th></tr>
                                @foreach($values as $v)
                                    <tr><td class="field-name">{{ $v->field?->displayLabel() }}</td><td @if($people->count() === 1) colspan="2" @endif>{{ $v->field?->displayValue($v->value) ?? '–' }}</td>@if($people->count() > 1)<td class="by">{{ $v->filled_by }}</td>@endif</tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </section>
            @endif

            @if($isHr || ($user['is_admin'] ?? false) || ($user['is_auditor'] ?? false))
                @php($caseLogs = \App\Models\ActivityLog::where('onboarding_id', $onboarding->id)->orderByDesc('id')->limit(100)->get())
                @if($caseLogs->isNotEmpty())
                    <details class="panel fold" @if($user['is_auditor'] ?? false) open @endif>
                        <summary><x-icon name="chevron-right" />{{ __('Protokoll zu diesem Vorgang') }} <span class="count">{{ $caseLogs->count() }}</span></summary>
                        <table class="cards log">
                            <tr><th>{{ __('Zeitpunkt') }}</th><th>{{ __('Ereignis') }}</th><th>{{ __('Benutzer') }}</th></tr>
                            @foreach($caseLogs as $log)
                                <tr>
                                    <td class="when" data-label="{{ __('Zeitpunkt') }}">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                                    <td class="lead" data-label="{{ __('Ereignis') }}">{{ $log->message }}@include('partials.log-details')</td>
                                    <td data-label="{{ __('Benutzer') }}">{{ $log->user ?? __('System') }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </details>
                @endif
            @endif

            @if($isHr)
                <section class="panel quiet no-print">
                    <h2>{{ $running ? __('Vorgang beenden') : __('Vorgang löschen') }}</h2>
                    <p class="hint">{{ $running
                        ? __('Abbrechen stoppt den Workflow und informiert den Vorgesetzten per E-Mail (Vorlage anpassbar in den Einstellungen). Löschen entfernt den Vorgang endgültig, samt seiner Angaben in Protokoll und Mail-Log.')
                        : __('Löschen entfernt den Vorgang endgültig, samt seiner Angaben in Protokoll und Mail-Log.') }}</p>
                    <div class="actions-row">
                        @if($running)
                            <form method="post" action="{{ route('onboardings.cancel', $onboarding) }}" class="inline-form" onsubmit="return confirm(@js(__('Vorgang wirklich abbrechen? Der Workflow wird gestoppt, der Vorgesetzte wird per E-Mail informiert; der Vorgang bleibt sichtbar.')))">
                                @csrf
                                <button class="danger">{{ __('Vorgang abbrechen') }}</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('onboardings.destroy', $onboarding) }}" class="inline-form" onsubmit="return confirm(@js(__('Vorgang endgültig löschen? Alle Angaben verschwinden, auch aus Protokoll und Mail-Log. Dass gelöscht wurde, bleibt mit Vorgangsnummer im Protokoll.')))">
                            @csrf @method('DELETE')
                            <button class="danger"><x-icon name="trash" />{{ __('Vorgang löschen') }}</button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
