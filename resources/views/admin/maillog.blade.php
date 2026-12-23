@extends('layout')
@section('title', __('Mail-Log'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Mail-Log') }}</h1>
        <p>{{ __('Alle ausgehenden E-Mails. Auf den Betreff klicken, um den vollständigen Nachrichtentext zu sehen. Im Demo-Modus werden Mails nicht wirklich zugestellt, aber hier protokolliert.') }}</p>
    </div>

    <div class="panel">
        @if($logs->isEmpty())
            <div class="empty"><x-icon name="mail" /><h2>{{ __('Noch keine E-Mails versendet.') }}</h2><p>{{ __('Sobald HR einen Vorgang anlegt, steht hier die erste Nachricht an den Vorgesetzten.') }}</p></div>
        @else
        <table class="cards log">
            <tr><th>{{ __('Zeitpunkt') }}</th><th>{{ __('Betreff') }}</th><th>{{ __('Empfänger') }}</th><th>{{ __('Status') }}</th></tr>
            @foreach($logs as $log)
                <tr>
                    <td class="when" data-label="{{ __('Zeitpunkt') }}">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                    <td class="lead" data-label="{{ __('Betreff') }}">
                        @if($log->redacted_at)
                            <span class="hint">{{ $log->case_number ? __('Vorgang Nr. :nr', ['nr' => $log->case_number]) . ': ' : '' }}{{ __('Persönliche Angaben nach der Löschung des Vorgangs entfernt am :datum', ['datum' => $log->redacted_at->format('d.m.Y H:i')]) }}</span>
                        @else
                            <details class="fold">
                                <summary><x-icon name="chevron-right" />{{ $log->subject }}</summary>
                                <div class="mail-text">{{ $log->body }}</div>
                            </details>
                        @endif
                    </td>
                    <td data-label="{{ __('Empfänger') }}">{{ $log->recipient }}</td>
                    <td data-label="{{ __('Status') }}">
                        <span class="badge {{ $log->status === \App\Models\MailLog::STATUS_SENT ? 'done' : 'overdue' }}"><x-icon :name="$log->status === \App\Models\MailLog::STATUS_SENT ? 'check' : 'alert'" />{{ $log->statusLabel() }}</span>
                        @if($log->error)<div class="hint">{{ $log->error }}</div>@endif
                    </td>
                </tr>
            @endforeach
        </table>
        @include('partials.pager', ['items' => $logs])
        @endif
    </div>
@endsection
