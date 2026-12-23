{{-- Frist eines Vorgangs: überfällig (rot, mit Wort und Symbol), heute, sonst das Datum
     Due date of a case: overdue (red, with word and symbol), today, otherwise the date --}}
@props(['case'])
@php($days = $case->daysLeft())
@if($days === null)
    <span class="hint none">{{ __('ohne Frist') }}</span>
@elseif($days < 0)
    <span class="badge overdue" title="{{ __('Frist war am :datum', ['datum' => $case->dueDate()->format('d.m.Y')]) }}"><x-icon name="alert" />{{ $days === -1 ? __('1 Tag überfällig') : __(':n Tage überfällig', ['n' => -$days]) }}</span>
@elseif($days === 0)
    <span class="badge open"><x-icon name="clock" />{{ __('heute fällig') }}</span>
@else
    <span class="num">{{ __('bis :datum', ['datum' => $case->dueDate()->format('d.m.Y')]) }}</span>
@endif
