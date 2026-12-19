@props(['name'])
<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('home') <path d="M3 11 12 3l9 8v9H3z M9 20v-6h6v6"/> @break
    @case('people') <circle cx="9" cy="8" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2 M16 5a3 3 0 0 1 0 6 M21 21v-2a6 6 0 0 0-3-5.2"/> @break
    @case('folder') <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M8 13h8 M12 9v8"/> @break
    @case('queue') <path d="M8 6h12 M8 12h12 M8 18h12 M4 6h.01 M4 12h.01 M4 18h.01" stroke-width="2.3"/> @break
    @case('report') <path d="M4 3v17h16 M8 16v-4 M13 16V7 M18 16V5"/> @break
    @case('settings') <circle cx="12" cy="12" r="3"/><path d="m10 3-.6 2.5a7 7 0 0 0-1.6.9l-2.5-.7-2 3.5 1.9 1.7a7 7 0 0 0 0 1.9l-1.9 1.8 2 3.4 2.5-.7a7 7 0 0 0 1.6 1l.6 2.5h4l.6-2.5a7 7 0 0 0 1.6-1l2.5.7 2-3.4-1.9-1.8a7 7 0 0 0 0-1.9l1.9-1.7-2-3.5-2.5.7a7 7 0 0 0-1.6-.9L14 3z"/> @break
    @case('audit') <path d="M12 21s7-3 7-10V6l-7-3-7 3v5c0 7 7 10 7 10z M9 12l2 2 4-4"/> @break
    @case('logout') <path d="M14 4h6v16h-6 M4 12h12 M8 8l-4 4 4 4"/> @break
    @case('add') <path d="M12 5v14 M5 12h14"/> @break
    @case('search') <circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 4 4"/> @break
    @case('calendar') <rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 3v6 M16 3v6 M4 11h16"/> @break
    @case('clock') <circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/> @break
    @case('bed') <path d="M3 18V7 M3 15h18v3 M3 11h5v4 M8 11h10a3 3 0 0 1 3 3v1"/> @break
    @case('arrow') <path d="m9 6-6 6 6 6 M3 12h18"/> @break
    @case('back') <path d="m15 6 6 6-6 6 M21 12H3"/> @break
    @case('external') <path d="M13 4h7v7 M20 4l-9 9 M17 13v6H5V7h6"/> @break
    @case('print') <path d="M7 8V3h10v5 M7 17H4V8h16v9h-3 M7 13h10v8H7z M16 11h1"/> @break
    @default <path d="M3 12h4l2-5 3 10 3-7 2 2h4"/>
@endswitch
</svg>
