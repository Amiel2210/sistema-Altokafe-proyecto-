@props([
    'showText' => true,
    'subtitle' => null,
    'iconClass' => 'h-8 w-8',
    'textClass' => 'text-xl',
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 select-none']) }}>
    <div class="flex shrink-0 items-center justify-center rounded-xl border border-[#798da6]/40 bg-[#490b1a] p-1.5 shadow-sm">
        <svg class="{{ $iconClass }} text-[#e5ded2]" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="100" cy="100" r="11" fill="currentColor"/>
            @foreach ([0, 72, 144, 216, 288] as $angle)
                <g transform="rotate({{ $angle }} 100 100)">
                    <path d="M100 14 C122 44, 122 76, 100 94 C78 76, 78 44, 100 14 Z"
                          stroke="currentColor" stroke-width="8.5" stroke-linejoin="round"/>
                    <g transform="rotate(36 100 100)">
                        <path d="M100 44 C114 62, 114 82, 100 94 C86 82, 86 62, 100 44 Z"
                              stroke="currentColor" stroke-width="7.5" stroke-linejoin="round"/>
                    </g>
                </g>
            @endforeach
        </svg>
    </div>

    @if ($showText)
        <div class="flex flex-col leading-tight">
            <span class="{{ $textClass }} font-bold tracking-tight text-[#e5ded2]">
                Altokafe
            </span>
            @if ($subtitle)
                <span class="text-[11px] font-medium uppercase tracking-widest text-[#798da6]">
                    {{ $subtitle }}
                </span>
            @endif
        </div>
    @endif
</div>
