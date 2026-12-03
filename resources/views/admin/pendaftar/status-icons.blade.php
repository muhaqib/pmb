@php
    $options = [
        [$values[0], $labels[0], 'check_circle', 'text-success'],
        [$values[1], $labels[1], 'cancel', 'text-error'],
        [$values[2], $labels[2], 'schedule', 'text-on-surface-variant'],
    ];
@endphp
@if (isset($compactId))
    @php
        $currentIndex = array_search($current, $values, true);
        [, $currentLabel, $currentIcon, $currentColor] = $options[$currentIndex === false ? 2 : $currentIndex];
        $currentLabel = $statusLabel ?? $currentLabel;
    @endphp
    <button type="button" popovertarget="{{ $compactId }}" class="compact-status-trigger {{ $currentColor }}"
            title="{{ $currentLabel }}" aria-label="{{ $currentLabel }}. Ubah {{ strtolower($groupLabel) }}">
        <span class="material-symbols-outlined icon-filled" aria-hidden="true">{{ $currentIcon }}</span>
    </button>
    <div id="{{ $compactId }}" popover class="compact-status-popover" role="group" aria-label="{{ $groupLabel }}">
        <p class="font-semibold">{{ $groupLabel }}</p>
        <p class="text-body-sm mb-3">{{ $currentLabel }}</p>
        @if (!empty($proofUrl))
            <a class="inline-block mb-3 text-primary underline" href="{{ $proofUrl }}" target="_blank" rel="noopener">Lihat bukti pembayaran</a>
        @endif
@endif
<form action="{{ $action }}" method="POST" class="flex flex-wrap gap-1" aria-label="{{ $groupLabel }}">
    @csrf
    @foreach ($options as [$value, $label, $icon, $color])
        <button type="submit" name="{{ $field }}" value="{{ $value }}" aria-label="{{ $label }}"
            aria-pressed="{{ $current === $value ? 'true' : 'false' }}" title="{{ $label }}"
            @disabled($current === $value)
            class="inline-grid place-items-center min-h-11 min-w-11 rounded-lg border {{ $color }} {{ $current === $value ? 'border-current bg-surface-high' : 'border-transparent hover:bg-surface-low' }}">
            <span class="material-symbols-outlined {{ $current === $value ? 'icon-filled' : '' }}" aria-hidden="true">{{ $icon }}</span>
        </button>
    @endforeach
</form>
@if (isset($compactId))
        <button type="button" popovertarget="{{ $compactId }}" popovertargetaction="hide" class="btn btn-sm btn-secondary mt-3">Tutup</button>
    </div>
@endif
