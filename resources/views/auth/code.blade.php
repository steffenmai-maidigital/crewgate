@extends('layout')
@section('title', __('Bestätigungscode'))
@section('content')
    <div class="panel auth">
        <h1>{{ __('Bestätigung') }}</h1>
        <p>{{ __('Geben Sie den 6-stelligen Code aus Ihrer Authenticator-App ein. Ohne Handy geht auch einer Ihrer Wiederherstellungscodes.') }}</p>
        <form method="post" action="{{ route('login.code') }}">
            @csrf
            <label for="code">{{ __('Code') }}</label>
            <input type="text" class="code-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="20">
            <button class="primary">{{ __('Bestätigen') }}</button>
        </form>
        <p class="login-legal"><a href="{{ route('login') }}">{{ __('Abbrechen') }}</a></p>
    </div>
@endsection
