<x-mail::message>
# {{ $announcement->title }}

{{ $announcement->body }}

@if ($announcement->expires_at)
> **Note:** This announcement expires on {{ $announcement->expires_at->format('d M Y, g:i A') }}.
@endif

**Best regards,**<br>
{{ config('app.name') }}
</x-mail::message>
