@props(['class' => 'size-14', 'showText' => true])

<span class="sg-logo">
    <img src="{{ asset('images/servigo-logo-2026.webp') }}" alt="{{ $showText ? '' : 'Servi-Go' }}" width="256" height="256" class="{{ $class }} object-contain">
    @if ($showText)
        Servi-Go
    @endif
</span>
