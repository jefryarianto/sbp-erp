@component('mail::message')
# {{ $title }}

{{ $message }}

@if($actionUrl && $actionText)
@component('mail::button', ['url' => $actionUrl])
{{ $actionText }}
@endcomponent
@endif

Terima kasih,
{{ config('app.name') }}
@endcomponent