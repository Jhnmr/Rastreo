{{-- Botón "Preguntar por WhatsApp" con el mensaje ya escrito. Variables: $message, $label y opcionalmente $class. --}}
@php($whatsappLink = app(\App\Support\WhatsApp::class)->link($message))
@if ($whatsappLink)
    <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="btn btn-whatsapp {{ $class ?? '' }}">
        <svg width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M13.6 2.3A7.9 7.9 0 0 0 1.1 11.9L0 16l4.2-1.1a7.9 7.9 0 0 0 3.8 1A7.9 7.9 0 0 0 13.6 2.3M8 14.5a6.6 6.6 0 0 1-3.4-.9l-.2-.1-2.5.6.7-2.4-.2-.3A6.6 6.6 0 1 1 8 14.5m3.6-4.9c-.2-.1-1.2-.6-1.4-.6-.2-.1-.3-.1-.4.1l-.6.8c-.1.1-.2.1-.4 0a5.4 5.4 0 0 1-2.7-2.3c-.2-.4.2-.3.6-1.1.1-.1 0-.2 0-.3L6 5c-.2-.4-.3-.3-.4-.3h-.4a.8.8 0 0 0-.5.2 2.3 2.3 0 0 0-.7 1.7 4 4 0 0 0 .8 2.1 9 9 0 0 0 3.5 3c1.3.6 1.8.6 2.4.5.4-.1 1.2-.5 1.4-1s.2-.9.1-1z"/></svg>
        {{ $label }}
    </a>
@endif
