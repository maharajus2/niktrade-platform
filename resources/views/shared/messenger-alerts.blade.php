@if (auth('web')->check() && ! auth('web')->user()->isArchived())
    <link rel="stylesheet" href="{{ asset('fonts/manrope/index.css') }}">
    <div id="messenger-alerts"
         class="nik-message-alerts"
         role="region"
         aria-label="Новые сообщения"
         aria-live="polite"
         data-user="{{ auth('web')->id() }}"
         data-cursor="{{ (int) \App\Models\Message::max('id') }}"
         data-endpoint="{{ route('messenger.notifications.index') }}"
         data-csrf="{{ csrf_token() }}"></div>
    @vite('resources/js/messenger-alerts.js')
@endif
