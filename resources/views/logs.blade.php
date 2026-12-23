@extends('layout')
@section('title', __('Protokoll'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Protokoll') }}</h1>
        <div class="actions-row">
            <form method="post" action="{{ route('logs.verify') }}" class="inline-form">@csrf<button class="secondary"><x-icon name="shield" />{{ __('Hash-Kette prüfen') }}</button></form>
            <a class="btn secondary" href="{{ route('logs.export') }}"><x-icon name="download" />{{ __('Als CSV exportieren') }}</a>
            <a class="btn" href="{{ route('logs.export_pdf') }}"><x-icon name="download" />{{ __('Audit-Bericht (PDF)') }}</a>
        </div>
        <p>{{ __('Das Protokoll ist append-only mit SHA-256-Hash-Kette (Manipulationsschutz gem. ISO/IEC 27001, A.8.15). Der Export enthält alle Einträge inkl. Löschungen und Hashes; jeder Export wird selbst protokolliert.') }}</p>
    </div>

    <div class="panel">
        <form method="get" action="{{ route('logs') }}" class="log-filter no-print">
            <label for="type">{{ __('Anzeigen') }}</label>
            <select id="type" name="type" onchange="this.form.submit()">
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key || (!$type && $key === ''))>{{ __($label) }}</option>
                @endforeach
            </select>
            <noscript><button class="secondary">{{ __('Filtern') }}</button></noscript>
        </form>
        <table class="cards log">
            <tr><th>{{ __('Zeitpunkt') }}</th><th>{{ __('Ereignis') }}</th><th>{{ __('Vorgang') }}</th><th>{{ __('Benutzer') }}</th><th>{{ __('Typ') }}</th></tr>
            @forelse($logs as $log)
                <tr>
                    <td class="when" data-label="{{ __('Zeitpunkt') }}">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                    <td class="lead" data-label="{{ __('Ereignis') }}">
                        {{ $log->message }}
                        @if($log->redacted_at)<div class="hint">{{ __('Persönliche Angaben nach der Löschung des Vorgangs entfernt am :datum', ['datum' => $log->redacted_at->format('d.m.Y H:i')]) }}</div>@endif
                        @include('partials.log-details')
                    </td>
                    <td @class(['none' => ! $log->onboarding_id && ! $log->caseLabel()]) data-label="{{ __('Vorgang') }}">
                        @if($log->onboarding_id)
                            <a href="{{ route('onboardings.show', $log->onboarding_id) }}">{{ $log->onboarding_name }}</a>
                            @if($log->onboarding)<small>{{ $log->onboarding->processLabel() }}</small>@endif
                        @else
                            {{ $log->caseLabel() ?? '–' }}
                        @endif
                    </td>
                    <td data-label="{{ __('Benutzer') }}">{{ $log->user ?? __('System') }}</td>
                    <td data-label="{{ __('Typ') }}"><span class="badge">{{ __(\App\Models\ActivityLog::LABELS[$log->type] ?? $log->type) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="hint">{{ __('Noch keine Protokolleinträge.') }}</td></tr>
            @endforelse
        </table>
        @include('partials.pager', ['items' => $logs])
        <p class="hint">{{ __('Wird ein Vorgang gelöscht, verlieren seine Einträge Namen und Einzelheiten. Zeitpunkt, Benutzer, Aktion und Vorgangsnummer bleiben. Löschungen erscheinen als eigener Typ „Löschungen“.') }}</p>
    </div>
@endsection
