{{-- Gráfica de barras sencilla (sin librerías): [['label' => 'Lun 1', 'value' => 3], ...] --}}
@props(['data', 'money' => false, 'height' => 'h-44'])

@php
    $data = collect($data);
    $max = max(1, $data->max('value'));
    $format = fn ($v) => $money ? '$'.number_format($v, 0, ',', '.') : number_format($v, 0, ',', '.');
@endphp

<div {{ $attributes->merge(['class' => "flex items-end gap-1.5 sm:gap-2 $height"]) }}>
    @foreach ($data as $point)
        @php($pct = $point['value'] > 0 ? max(6, round($point['value'] / $max * 100)) : 0)
        <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
            <span class="text-[10px] font-black text-gray-400 opacity-0 transition-opacity group-hover:opacity-100 {{ $loop->last ? 'opacity-100' : '' }}">{{ $point['value'] ? $format($point['value']) : '' }}</span>
            <div class="relative w-full flex-1 flex items-end">
                <div class="w-full rounded-t-lg rounded-b-sm transition-all {{ $loop->last ? 'bg-primary' : 'bg-primary/30 group-hover:bg-primary/60' }}" style="height: {{ $pct }}%; min-height: 3px; {{ $pct === 0 ? 'opacity:.25' : '' }}"></div>
            </div>
            <span class="w-full truncate text-center text-[10px] font-bold {{ $loop->last ? 'text-primary' : 'text-gray-500' }}">{{ $point['label'] }}</span>
        </div>
    @endforeach
</div>
