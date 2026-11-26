@props([
    'src' => null,
    'alt' => 'Produk',
    'size' => 'w-20 h-20',
    'outOfStock' => false,
])

<div {{ $attributes->merge(['class' => "{$size} rounded-lg bg-[#F7F7F5] border border-neutral-200 overflow-hidden flex-shrink-0 relative"]) }}>
    @if($src)
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="lazy"
            class="w-full h-full object-cover {{ $outOfStock ? 'opacity-50 grayscale' : '' }}"
            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
        >
        <div class="w-full h-full hidden items-center justify-center bg-[#F7F7F5] text-[#1a4734]/40">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            </svg>
        </div>
    @else
        <div class="w-full h-full flex items-center justify-center bg-[#F7F7F5] text-[#1a4734]/40">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            </svg>
        </div>
    @endif
</div>
