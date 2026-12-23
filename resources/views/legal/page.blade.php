@extends('layout')
@section('title', $title)
@section('content')
    <div class="panel legal-page">
        <h1>{{ $title }}</h1>
        {!! $html !!}
    </div>
    <p><a class="btn secondary" href="{{ url('/') }}"><x-icon name="arrow-left" />{{ __('Zur Startseite') }}</a></p>
@endsection
