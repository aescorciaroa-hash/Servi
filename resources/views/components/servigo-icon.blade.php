@props(['outline' => false])

<svg xmlns="http://www.w3.org/2000/svg"
    {{ $attributes->merge(['width' => 24, 'height' => 24, 'role' => 'img', 'aria-label' => 'Servi-Go']) }}
    viewBox="{{ $outline ? '0 0 48 48' : '29 35 454 454' }}">
    @if ($outline)
        <g fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M35.8 20A16 16 0 1 0 7 28.3L20 44l5.5-6.7" />
            <path d="M10 25v-9h6m0 9V10h8v15m0-11h6v6M10 25h14" />
            <path d="M20 14v1m0 5v1" />
            <circle cx="33" cy="31" r="8" />
            <path d="m39 37 6 6" />
        </g>
    @else
        @php($prefix = uniqid('servigo-').'-')
        @include('components.servigo-art', ['prefix' => $prefix])
    @endif
</svg>
