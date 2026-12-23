{{-- Laufzettel eines Vorgangs: jede Station mit Haken, Person und Zeitpunkt, die aktuelle hervorgehoben
     Routing slip of a case: every station with tick, person and time, the current one highlighted --}}
<section class="slip" aria-labelledby="slip-title">
    <header>
        <h2 id="slip-title">{{ __('Laufzettel') }}</h2>
        <span class="hint">{{ __('Vorgang Nr. :nr', ['nr' => $onboarding->id]) }}</span>
    </header>
    <ol>
        @foreach(\App\Support\Stations::of($onboarding) as $s)
            <li @class(['station', 'done' => $s['done'], 'current' => $s['current'], 'overdue' => $s['overdue']]) @if($s['current']) aria-current="step" @endif>
                <span class="box" aria-hidden="true">@if($s['done'])<x-icon name="check" />@endif</span>
                <b class="station-name">{{ $s['label'] }}</b>
                <span class="station-note">{{ $s['note'] }}@if($s['who'])<span class="station-who"> · {{ $s['who'] }}</span>@endif</span>
                @if($s['when'])<time>{{ $s['when'] }}</time>@endif
                @if($s['current'] && $onboarding->dueDate())<x-due :case="$onboarding" />@endif
            </li>
        @endforeach
    </ol>
    @if($onboarding->status === 'cancelled')
        <p class="stamp">{{ __('abgebrochen') }}</p>
    @endif
</section>
