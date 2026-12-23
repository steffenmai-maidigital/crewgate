{{-- Symbol aus public/img/icons.svg: <x-icon name="plus" />. Ohne label reiner Schmuck (für Vorlesehilfen
     unsichtbar), mit label ein benanntes Bild. Farbe und Größe kommen von der umgebenden Schrift.

     Symbol from public/img/icons.svg: <x-icon name="plus" />. Without label pure decoration (hidden from
     screen readers), with label a named image. Colour and size come from the surrounding text. --}}
@props(['name', 'label' => null])
<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif focusable="false"><use href="{{ asset('img/icons.svg') }}?v={{ config('version.build') }}#{{ $name }}"/></svg>
