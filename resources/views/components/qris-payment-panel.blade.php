@props([
    'role' => 'user',
    'compact' => false,
])

<div class="bg-white border border-[#1a4734]/20 rounded-xl p-3.5 space-y-3">
    <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-neutral-100">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-lg bg-[#1a4734] text-[#f9dd9c] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h2m2-3h2v6h-6v-2m0-2h2"/>
                </svg>
            </span>
            <div class="min-w-0">
                <p class="font-bold text-[14px] text-[#1a4734] leading-tight">QRIS Laris Selalu Rejeki</p>
                <p class="text-[11px] font-semibold text-neutral-500 tabular-nums mt-0.5">NMID: ID2984848200192838</p>
            </div>
        </div>

        <button
            type="button"
            @click="$dispatch('open-qris-zoom')"
            class="bg-[#f9dd9c] text-[#1a4734] hover:opacity-95 px-2.5 min-h-[34px] rounded-lg font-bold text-[12px] inline-flex items-center gap-1 flex-shrink-0"
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
            </svg>
            <span>Perbesar</span>
        </button>
    </div>

    <div class="bg-[#F7F7F5] border border-neutral-200 rounded-lg p-2.5 flex flex-col items-center">
        <button
            type="button"
            @click="$dispatch('open-qris-zoom')"
            class="block w-full focus:outline-none"
            title="Ketuk untuk memperbesar kode QRIS"
        >
            <img
                src="{{ asset('images/qris-lsr.jpg') }}"
                alt="QRIS Laris Selalu Rejeki - NMID ID2984848200192838"
                class="mx-auto w-full {{ $compact ? 'max-w-[210px]' : 'max-w-[260px]' }} h-auto rounded-lg border border-neutral-200 bg-white object-contain"
            >
        </button>
    </div>

    <p class="text-[12px] font-medium text-neutral-600 leading-relaxed">
        @if($role === 'seller')
            Tunjukkan QRIS di atas kepada pembeli untuk dipindai, lalu pastikan pembayaran masuk sebelum menekan <strong>Proses Kasir</strong>.
        @else
            Pindai kode QRIS di atas menggunakan aplikasi e-wallet atau m-banking Anda, lalu selesaikan checkout. Status pesanan awal tetap <strong>Belum Lunas</strong> hingga dikonfirmasi Seller.
        @endif
    </p>

    <div class="grid grid-cols-2 gap-2">
        <button
            type="button"
            @click="$dispatch('open-qris-zoom')"
            class="bg-[#1a4734] text-white min-h-[40px] px-3 rounded-lg font-semibold text-[13px] inline-flex items-center justify-center gap-1.5 hover:opacity-95 active:scale-[0.99] transition-all"
        >
            <svg class="w-4 h-4 text-[#f9dd9c]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/>
            </svg>
            <span>Perbesar QRIS</span>
        </button>
        <a
            href="{{ asset('images/qris-lsr.jpg') }}"
            download="QRIS-Laris-Selalu-Rejeki.jpg"
            class="bg-[#f9dd9c] text-[#1a4734] min-h-[40px] px-3 rounded-lg font-bold text-[13px] inline-flex items-center justify-center gap-1.5 hover:opacity-95 active:scale-[0.99] transition-all"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <span>Simpan QR</span>
        </a>
    </div>
</div>
