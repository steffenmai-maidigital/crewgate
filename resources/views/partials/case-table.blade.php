{{-- Liste von Vorgängen. $cases = Collection; $closed = true für abgeschlossene (ohne Frist)
     List of cases. $cases = collection; $closed = true for completed ones (no due date) --}}
@php($closed = $closed ?? false)
<table class="cards cases">
    <tr><th>{{ __('Mitarbeiter') }}</th><th>{{ __('Datum') }}</th><th>{{ $closed ? __('Stand') : __('Liegt bei') }}</th>@unless($closed)<th>{{ __('Frist') }}</th>@endunless</tr>
    @foreach($cases as $o)
        <tr>
            <td class="lead" data-label="{{ __('Mitarbeiter') }}"><a href="{{ route('onboardings.show', $o) }}">{{ $o->fullName() }}</a><small>{{ $o->processLabel() }} · {{ $o->department ?? __('ohne Abteilung') }}</small></td>
            <td class="date" data-label="{{ __('Datum') }}">{{ $o->start_date?->format('d.m.Y') ?? '–' }}</td>
            <td data-label="{{ $closed ? __('Stand') : __('Liegt bei') }}">@if($closed)@if($o->status === 'cancelled')<span class="badge cancelled">{{ $o->statusLabel() }}</span>@else{{ $o->completed_at ? __('abgeschlossen am :datum', ['datum' => $o->completed_at->format('d.m.Y')]) : $o->statusLabel() }}@endif @else<x-progress :case="$o" />@endif</td>
            @unless($closed)<td class="due" data-label="{{ __('Frist') }}"><x-due :case="$o" /></td>@endunless
        </tr>
    @endforeach
</table>
