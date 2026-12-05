@props(['name'])
<svg {{ $attributes->class(['solar-icon']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('users')
            <path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M17 4.4a3.5 3.5 0 0 1 0 6.7M20 20v-1.5a4.5 4.5 0 0 0-3-4.24"/>
            @break
        @case('jobs')
            <rect x="4.5" y="5.5" width="15" height="15" rx="2"/><path d="M9 5.5V4h6v1.5M8 10h8M8 13.5h8M8 17h5"/>
            @break
        @case('activity')
            <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2M8.5 3.8 7 2.5M15.5 3.8 17 2.5"/>
            @break
        @case('quotation')
            <path d="M6 3.5h8l4 4V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1z"/><path d="M14 3.5v4h4M9 11h6M9 14.5h6M9 18h4"/>
            @break
        @case('stock')
            <path d="m12 3 8 4.3v9.4L12 21l-8-4.3V7.3zM4.4 7.5 12 12l7.6-4.5M12 12v9M8 5.1l8 4.4"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
            @break
        @case('arrow-up')
            <path d="M5 17 17 5M7 5h10v10"/>
            @break
        @case('tool')
            <path d="M14.5 6.5a4.5 4.5 0 0 0-5.65 5.65l-5.4 5.4a2.12 2.12 0 0 0 3 3l5.4-5.4A4.5 4.5 0 0 0 17.5 9.5l-2.8 2.8-3-3z"/>
            @break
        @case('message')
            <rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4.5 7 7.5 5.5L19.5 7"/>
            @break
        @case('check')
            <path d="m5 12 4.5 4.5L19 7"/>
            @break
    @endswitch
</svg>
