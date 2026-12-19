@props(['name'])
@php
    $paths = [
        'home' => 'M3 11l9-8 9 8M5 9.5V21h5v-6h4v6h5V9.5',
        'box' => 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8',
        'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6',
        'users' => 'M16 20v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 10a4 4 0 100-8 4 4 0 000 8zM22 20v-2a4 4 0 00-3-3.9M16 2.1a4 4 0 010 7.8',
        'cog' => 'M4 6h10M18 6h2M4 12h2M10 12h10M4 18h12M20 18h0M16 4v4M8 10v4M18 16v4',
        'plus' => 'M12 5v14M5 12h14',
        'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V3h6v4',
        'edit' => 'M4 20h4L20 8l-4-4L4 16v4zM14 6l4 4',
        'drag' => 'M4 7h16M4 12h16M4 17h16',
        'moon' => 'M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z',
        'search' => 'M11 19a8 8 0 100-16 8 8 0 000 16zM21 21l-4.3-4.3',
        'print' => 'M6 9V3h12v6M6 18H4v-7h16v7h-2M6 14h12v7H6z',
        'out' => 'M10 17l5-5-5-5M15 12H3M13 3h6a2 2 0 012 2v14a2 2 0 01-2 2h-6',
        'phone' => 'M5 3h4l2 5-2.5 1.5a11 11 0 006 6L16 13l5 2v4a2 2 0 01-2 2A16 16 0 013 5a2 2 0 012-2z',
        'image' => 'M4 4h16v16H4zM8.5 10a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM20 15l-5-5L5 20',
        'x' => 'M6 6l12 12M18 6L6 18',
        'right' => 'M9 5l7 7-7 7',
        'info' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 11v5M12 8h.01',
        'share' => 'M18 8a3 3 0 100-6 3 3 0 000 6zM6 15a3 3 0 100-6 3 3 0 000 6zM18 22a3 3 0 100-6 3 3 0 000 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
        'check' => 'M5 12l5 5L19 7',
        'left' => 'M15 5l-7 7 7 7',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
