@extends('layout')
@section('title', __('Übersicht'))
@section('content')
    @php
        $is = fn (string $right) => (bool) ($user[$right] ?? false);
        $running = collect($lists)->flatten(1);
        $isLate = fn ($o) => ($o->daysLeft() ?? 0) < 0;
        $late = $todo->pluck('case')->concat($running)->unique('id')->filter($isLate)->count();
        // Mehrere eigene Abteilungen: dann muss auch am Telefon dabeistehen, welche gemeint ist
        // Several own departments: then the phone also has to say which one is meant
        $manyRoles = $todo->pluck('role.id')->filter()->unique()->count() > 1;
        $headerOnly = ! $is('is_hr') && ! $is('is_admin') && ! $is('is_auditor') && empty($user['role_ids']);
        $headings = [
            'hr' => [__('Offene Vorgänge'), null],
            'own' => [__('Ihre Vorgänge'), null],
            'department' => [__('Vorgänge in Ihrer Abteilung') . ' (' . ($user['department'] ?? '') . ')', $headerOnly ? __('Zu diesen Vorgängen sehen Sie nur Name, Art, Datum und Stand.') : null],
            'participating' => [__('Vorgänge mit Ihrer Abteilung'), __('Sie sehen darin die Felder Ihrer Abteilung sowie die zusätzlich freigegebenen Daten anderer Abteilungen.')],
        ];
        $tasks = [
            'acknowledge' => fn ($t) => $t['data_ready'] ? __('Erhalt quittieren') : __('Angaben ergänzen und quittieren'),
            'prepare' => fn () => __('Angaben für die Abteilungen pflegen'),
            'close' => fn () => __('Abschließen, alle haben quittiert'),
        ];
    @endphp

    <div class="page-head">
        <h1>{{ __('Übersicht') }}</h1>
        @if($is('can_create'))
            <a class="btn" href="{{ route('onboardings.create') }}"><x-icon name="plus" />{{ __('Neuer Vorgang') }}</a>
        @elseif($is('is_auditor'))
            <a class="btn" href="{{ route('logs') }}"><x-icon name="history" />{{ __('Protokoll und Audit-Bericht') }}</a>
        @endif
        {{-- Bestand auf einen Blick, bewusst klein: Entscheiden kann man danach nichts
             Totals at a glance, deliberately small: nothing can be decided from them --}}
        <p class="counts">
            @if($late)<a class="badge overdue" href="{{ $todo->pluck('case')->contains($isLate) ? '#todo' : '#open' }}"><x-icon name="alert" />{{ $late === 1 ? __('1 überfällig') : __(':n überfällig', ['n' => $late]) }}</a>@endif
            <span><span class="num">{{ $stats['draft'] }}</span> <span class="lbl">{{ __('in Vorbereitung') }}</span></span>
            <span><span class="num">{{ $stats['active'] }}</span> <span class="lbl">{{ __('in Bearbeitung') }}</span></span>
            <span><span class="num">{{ $stats['done'] }}</span> <span class="lbl">{{ __('abgeschlossen') }}</span></span>
        </p>
    </div>

    @if($todo->isNotEmpty())
        <section class="panel todo" id="todo">
            <div class="panel-head">
                <h2>{{ __('Zu erledigen') }}</h2>
                <span class="hint">{{ $todo->count() === 1 ? __('1 Aufgabe') : __(':n Aufgaben', ['n' => $todo->count()]) }}</span>
            </div>
            <table class="cards cases">
                <tr><th>{{ __('Mitarbeiter') }}</th><th>{{ __('Aufgabe') }}</th><th>{{ __('Datum') }}</th><th>{{ __('Frist') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
                @foreach($todo as $t)
                    @php($o = $t['case'])
                    <tr>
                        <td class="lead" data-label="{{ __('Mitarbeiter') }}"><a href="{{ route('onboardings.show', $o) }}">{{ $o->fullName() }}</a><small>{{ $o->processLabel() }} · {{ $o->department ?? __('ohne Abteilung') }}</small></td>
                        <td @class(['task', 'keep' => $manyRoles]) data-label="{{ __('Aufgabe') }}">{{ $tasks[$t['kind']]($t) }}@if($t['kind'] === 'acknowledge')<span class="hint"> · {{ $t['role']->displayName() }}</span>@endif</td>
                        <td class="date" data-label="{{ __('Datum') }}">{{ $o->start_date?->format('d.m.Y') ?? '–' }}</td>
                        <td class="due" data-label="{{ __('Frist') }}"><x-due :case="$o" /></td>
                        <td class="actions">
                            @if($t['kind'] === 'close')
                                <form method="post" action="{{ route('onboardings.close', $o) }}" class="inline-form" onsubmit="return confirm(@js(__('Vorgang abschließen? Danach beginnt die Aufbewahrungsfrist.')))">
                                    @csrf
                                    <button class="secondary small strong">{{ __('Abschließen') }}</button>
                                </form>
                            @elseif($t['kind'] === 'acknowledge' && $t['data_ready'])
                                <form method="post" action="{{ route('onboardings.acknowledge', [$o, $t['role']]) }}" class="inline-form">
                                    @csrf
                                    <button class="secondary small strong"><x-icon name="check" />{{ __('Erhalt quittieren') }}</button>
                                </form>
                            @else
                                <a class="btn secondary small strong" href="{{ route('onboardings.show', $o) }}">{{ $t['kind'] === 'prepare' ? __('Angaben pflegen') : __('Angaben ergänzen') }}</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
            @if($todo->contains('kind', 'acknowledge'))
                <p class="hint">{{ __('Quittieren übernimmt die vorliegenden Daten unverändert. Zum Anpassen der Daten den Vorgang öffnen.') }}</p>
            @endif
        </section>
    @else
        <section class="panel all-done">
            <x-icon name="check-circle" />
            <div>
                <p>{{ __('Zurzeit wartet keine Aufgabe auf Sie.') }}</p>
                @if($is('is_auditor'))
                    <p class="hint">{{ __('Für die Prüfung finden Sie unter „Protokoll“ alle Einträge, den Audit-Bericht als PDF und die Prüfung der Hash-Kette.') }}</p>
                @elseif($running->isEmpty())
                    <p class="hint">{{ __('Sobald ein Vorgang Ihre Abteilung betrifft, erscheint er hier. Mehr dazu unter „Hilfe“ im Footer.') }}</p>
                @endif
            </div>
        </section>
    @endif

    @foreach($lists as $key => $cases)
        @continue($cases->isEmpty())
        <section class="panel" @unless(isset($anchored)) id="open" @endunless>
            @php($anchored = true)
            <h2>{{ $headings[$key][0] }} <span class="count">{{ $cases->count() }}</span></h2>
            @include('partials.case-table', ['cases' => $cases])
            @if($headings[$key][1])<p class="hint">{{ $headings[$key][1] }}</p>@endif
        </section>
    @endforeach

    @if($finished->isNotEmpty())
        <details class="panel fold">
            <summary><x-icon name="chevron-right" />{{ __('Abgeschlossene Vorgänge') }} <span class="count">{{ $finished->count() }}</span></summary>
            @include('partials.case-table', ['cases' => $finished, 'closed' => true])
            <p class="hint">{{ __('Abgeschlossene Vorgänge werden nach Ablauf der eingestellten Aufbewahrungsfrist automatisch gelöscht.') }}</p>
        </details>
    @endif

    {{-- Erklärt den Ablauf; offen nur, solange es noch nichts zu sehen gibt
         Explains the process; only open while there is nothing to see yet --}}
    <details class="panel fold" @if($todo->isEmpty() && $running->isEmpty()) open @endif>
        <summary><x-icon name="chevron-right" />{{ __('So läuft ein Vorgang') }}</summary>
        @if($workflow->isEmpty())
            <p class="hint">{{ __('Noch keine Rollen im Workflow. Im Backend unter „Rollen“ pflegen.') }}</p>
        @else
            <ol class="route">
                @foreach(\App\Support\Stations::general($workflow) as $s)
                    <li class="station"><b class="station-name">{{ $s['label'] }}</b><span>{{ $s['note'] }}</span></li>
                @endforeach
            </ol>
            <p class="hint">{{ __('Alle Abteilungen werden gleichzeitig benachrichtigt und quittieren unabhängig voneinander.') }}</p>
        @endif
    </details>
@endsection
