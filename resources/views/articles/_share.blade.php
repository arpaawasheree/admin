@php
    $encodedUrl = urlencode($shareUrl);
    $encodedText = urlencode($shareTitle);
@endphp
<div class="share" aria-label="Bagikan artikel">
    <a href="https://wa.me/?text={{ $encodedText }}%20{{ $encodedUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke WhatsApp" title="WhatsApp">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.2A9 9 0 1 0 12 3Zm0 2a7 7 0 0 1 5.6 11.2l-.3.4.6 2.2-2.3-.6-.4.2A7 7 0 1 1 12 5Zm-3 3.4c-.3 0-.6.1-.8.4-.3.4-.7 1-.7 1.9 0 .9.6 1.8.7 2 .1.1 1.2 2 3 2.8 1.5.6 1.9.5 2.2.5.4 0 1.2-.5 1.3-1 .2-.5.2-.9.1-1l-.6-.3c-.2-.1-1.2-.6-1.4-.6-.2-.1-.3-.1-.5.1l-.6.8c-.1.2-.3.2-.5.1-.2-.1-.9-.3-1.6-1-.6-.5-1-1.1-1.1-1.3-.1-.2 0-.3.1-.4l.3-.4c.1-.1.2-.2.2-.4.1-.1 0-.3 0-.4l-.5-1.2c-.1-.3-.3-.3-.5-.3H9Z"/></svg>
    </a>
    <a href="https://twitter.com/intent/tweet?text={{ $encodedText }}&amp;url={{ $encodedUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke X" title="X">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.5 3h3l-6.6 7.6L21.8 21h-5.9l-4.6-6-5.3 6H3l7-8L2.5 3h6l4.2 5.5L17.5 3Zm-1 16h1.6L7.6 4.6H5.9L16.5 19Z"/></svg>
    </a>
    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke Facebook" title="Facebook">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.5-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.3v3h2.7v8h3.5Z"/></svg>
    </a>
    <a href="https://t.me/share/url?url={{ $encodedUrl }}&amp;text={{ $encodedText }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke Telegram" title="Telegram">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.5 4.5 18.6 19c-.2 1-.8 1.2-1.6.8l-4.4-3.2-2.1 2c-.2.2-.4.4-.9.4l.3-4.5 8.2-7.4c.4-.3-.1-.5-.5-.2L7.5 13.5 3.1 12c-1-.3-1-1 .2-1.4l17-6.6c.8-.3 1.5.2 1.2 1.5Z"/></svg>
    </a>
    <button type="button" data-copy-link="{{ $shareUrl }}" aria-label="Salin tautan artikel" title="Salin tautan">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.6 13.4a4 4 0 0 0 5.7 0l2.1-2.1a4 4 0 0 0-5.7-5.7l-1.2 1.2 1.4 1.4 1.2-1.2a2 2 0 0 1 2.9 2.9l-2.1 2.1a2 2 0 0 1-2.9 0l-1.4 1.4Zm2.8-2.8a4 4 0 0 0-5.7 0l-2.1 2.1a4 4 0 0 0 5.7 5.7l1.2-1.2-1.4-1.4-1.2 1.2a2 2 0 0 1-2.9-2.9l2.1-2.1a2 2 0 0 1 2.9 0l1.4-1.4Z"/></svg>
    </button>
</div>
