@props(['outline' => false])

<svg xmlns="http://www.w3.org/2000/svg"
    {{ $attributes->merge(['width' => 24, 'height' => 24, 'role' => 'img', 'aria-label' => 'Servi-Go']) }}
    viewBox="{{ $outline ? '0 0 24 24' : '29 35 454 454' }}">
    @if ($outline)
        <g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="M10.5 21C8 18 2 12.5 2 9a8.5 8.5 0 0 1 17 0" />
            <path d="M6 12V8h3v4m0 0V5h4v5m-7 2h5" />
            <circle cx="16" cy="15" r="4" />
            <path d="m19 18 3 3" />
        </g>
    @else
        @php($prefix = uniqid('servigo-').'-')
        @include('components.servigo-art', ['prefix' => $prefix])
    @endif
</svg>
