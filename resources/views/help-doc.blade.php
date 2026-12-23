@extends('layout')
@section('title', __($title))
@section('content')
    <p><a href="{{ route('help') }}"><x-icon name="arrow-left" /> {{ __('Hilfe') }}</a></p>
    <div class="panel">
        <div class="md-body">{!! $html !!}</div>
    </div>
    <nav class="panel quiet no-print" aria-label="{{ __('Weitere Dokumente:') }}">
        <p class="hint">{{ __('Weitere Dokumente:') }}
            @foreach($docs as $key => [$label, $file, $adminOnly])
                @continue($key === $doc || ($adminOnly && ! $isAdmin))
                <a href="{{ route('help.doc', $key) }}">{{ __($label) }}</a>{{ ! $loop->last ? ' · ' : '' }}
            @endforeach
        </p>
    </nav>
@endsection
