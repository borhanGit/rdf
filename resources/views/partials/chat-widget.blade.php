@php
    $waEnabled = (bool) filter_var(setting('whatsapp_chat_enabled', false), FILTER_VALIDATE_BOOLEAN);
    $waRaw = preg_replace('/\D+/', '', (string) setting('whatsapp_number', ''));
    if ($waRaw !== '' && str_starts_with($waRaw, '01') && strlen($waRaw) === 11) {
        $waRaw = '88' . $waRaw;
    }
    $waMessage = trim((string) setting('whatsapp_message', ''));
    $waUrl = $waRaw !== ''
        ? 'https://wa.me/' . $waRaw . ($waMessage !== '' ? '?text=' . rawurlencode($waMessage) : '')
        : null;

    $msngrEnabled = (bool) filter_var(setting('messenger_chat_enabled', false), FILTER_VALIDATE_BOOLEAN);
    $msngrUser = trim((string) setting('messenger_username', ''));
    $msngrUrl = $msngrUser !== '' ? 'https://m.me/' . ltrim($msngrUser, '@') : null;

    $showWa = $waEnabled && $waUrl;
    $showMsngr = $msngrEnabled && $msngrUrl;
@endphp

@if ($showWa || $showMsngr)
    <div class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3" x-data="{ chatOpen: false }">
        @if ($showWa && $showMsngr)
            {{-- Both enabled: expandable menu --}}
            <div x-show="chatOpen" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                @click.away="chatOpen = false"
                x-cloak
                class="flex flex-col items-end gap-2.5 mb-1">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                    style="background-color: #25D366;"
                    class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-full text-white text-sm font-semibold shadow-lg transition-transform hover:scale-105">
                    <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.281-.297.609-.375.813-.375h.594c.188 0 .438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.141.328-.297.5-.141.172-.313.391-.438.516-.141.141-.297.297-.125.594.172.297.766 1.266 1.641 2.047 1.125 1 2.078 1.313 2.375 1.469.297.141.469.125.641-.078.172-.203.75-.875.953-1.172.203-.297.406-.25.672-.156.266.094 1.719.813 2.016.953.297.156.484.219.563.344.078.125.078.734-.172 1.438z"/></svg>
                    <span>WhatsApp</span>
                </a>

                <a href="{{ $msngrUrl }}" target="_blank" rel="noopener noreferrer"
                    style="background-color: #0084FF;"
                    class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-full text-white text-sm font-semibold shadow-lg transition-transform hover:scale-105">
                    <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.145 2 11.258c0 2.912 1.454 5.512 3.727 7.211V22l3.405-1.869c.909.252 1.872.387 2.868.387 5.523 0 10-4.145 10-9.26C22 6.145 17.523 2 12 2zm1.003 12.466l-2.548-2.718-4.97 2.718 5.467-5.802 2.61 2.718 4.908-2.718-5.467 5.802z"/></svg>
                    <span>Messenger</span>
                </a>
            </div>

            <button type="button" @click="chatOpen = !chatOpen" aria-label="Chat with us"
                class="w-14 h-14 rounded-full bg-primary-600 hover:bg-primary-700 text-white shadow-xl flex items-center justify-center transition-transform hover:scale-105 focus:outline-none focus:ring-4 focus:ring-primary-500/30">
                <svg x-show="!chatOpen" class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <svg x-show="chatOpen" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        @elseif ($showWa)
            {{-- Only WhatsApp enabled --}}
            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" title="Chat on WhatsApp"
                style="background-color: #25D366;"
                class="w-14 h-14 rounded-full text-white shadow-xl flex items-center justify-center transition-transform hover:scale-105">
                <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.281-.297.609-.375.813-.375h.594c.188 0 .438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.141.328-.297.5-.141.172-.313.391-.438.516-.141.141-.297.297-.125.594.172.297.766 1.266 1.641 2.047 1.125 1 2.078 1.313 2.375 1.469.297.141.469.125.641-.078.172-.203.75-.875.953-1.172.203-.297.406-.25.672-.156.266.094 1.719.813 2.016.953.297.156.484.219.563.344.078.125.078.734-.172 1.438z"/></svg>
            </a>
        @else
            {{-- Only Messenger enabled --}}
            <a href="{{ $msngrUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Chat on Messenger" title="Chat on Messenger"
                style="background-color: #0084FF;"
                class="w-14 h-14 rounded-full text-white shadow-xl flex items-center justify-center transition-transform hover:scale-105">
                <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.145 2 11.258c0 2.912 1.454 5.512 3.727 7.211V22l3.405-1.869c.909.252 1.872.387 2.868.387 5.523 0 10-4.145 10-9.26C22 6.145 17.523 2 12 2zm1.003 12.466l-2.548-2.718-4.97 2.718 5.467-5.802 2.61 2.718 4.908-2.718-5.467 5.802z"/></svg>
            </a>
        @endif
    </div>
@endif
