{{-- Laufzettel im Kleinen: ein Kästchen je Station, daneben, bei wem der Vorgang liegt
     The routing slip in small: one box per station, next to it who the case is with --}}
@props(['case'])
@php
    $stations = \App\Support\Stations::of($case);
    $at = collect($stations)->where('current', true)->pluck('label');
@endphp
<div class="progress">
    <span class="boxes" aria-hidden="true">
        @foreach($stations as $s)<i @class(['done' => $s['done'], 'current' => $s['current'] && ! $s['overdue'], 'overdue' => $s['overdue']])></i>@endforeach
    </span>
    <span>
        @switch($case->status)
            @case('draft'){{ $case->supervisor_name ?? $case->supervisor_username }} <span class="hint">{{ $case->statusLabel() }}</span>@break
            @case('open'){{ $at->join(', ') ?: '–' }} <span class="hint">{{ $case->statusLabel() }}</span>@break
            @case('review')HR <span class="hint">{{ $case->statusLabel() }}</span>@break
            @default{{ $case->statusLabel() }}
        @endswitch
    </span>
</div>
