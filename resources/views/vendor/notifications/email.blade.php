@component('mail::message')
{{-- Greeting --}}
@if (! empty($greeting))
    <span style="color:#009A75;font-size:14.0pt;">{!! $greeting !!}</span>
@else
@if ($level == 'error')
# @lang('Whoops!')
@else
# @lang('Hello!')
@endif
@endif

{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Action Button --}}
@isset($actionText)
<?php
    switch ($level) {
        case 'success':
            $color = 'green';
            break;
        case 'error':
            $color = 'red';
            break;
        default:
            $color = 'blue';
    }
?>
@component('mail::button', ['url' => $actionUrl, 'color' => $color])
{{ $actionText }}
@endcomponent
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{!! $line !!}

@endforeach

{{-- Salutation --}}
@if (! empty($salutation))
{{ $salutation }}
@else
@lang('Regards'),<br><span style="color:#06736A;font-size:14.0pt;">{{ config('app.name') }}</span>
@endif

{{-- Subcopy --}}
@isset($actionText)
@component('mail::subcopy')
{!! __('mail.subcopy',['actionText' => $actionText,'actionURL' => $actionUrl]) !!}


@endcomponent
@endisset
@endcomponent
