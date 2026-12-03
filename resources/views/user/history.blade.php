@extends('layouts.mobile', ['title' => 'Riwayat Pesanan - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="lsrHistoryController()">

    <!-- Header -->
    <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200">
        <h2 class="font-bold text-[17px] text-[#1a4734] tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-[#1a4734]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Riwayat Pesanan Saya</span>
        </h2>
        <span class="text-[12px] font-bold px-2.5 py-1 rounded-full bg-[#f9dd9c] text-[#1a4734] tabular-nums">
            {{ $orders->count() }} Transaksi
        </span>
    </div>

    <!-- Printer Connection Bar & Modal -->
    @include('partials.printer-controls')

    @forelse($orders as $ord)
        @php
            $isPaid = $ord->status === 'paid';
            $isCancelled = $ord->status === 'cancelled';
            $isPending = $ord->status === 'pending';
            $orderPayload = json_encode($ord->toReceiptPayload());
        @endphp
        <div class="bg-white rounded-xl border {{ $isPaid ? 'border-neutral-200' : ($isCancelled ? 'border-neutral-300 bg-neutral-50/75' : 'border-[#870903]/35') }} p-4 space-y-3">
            <!-- Header of Order Card -->
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-100">
                <div>
                    <span class="font-bold text-[15px] text-[#1a4734] tabular-nums block">#{{ $ord->order_number }}</span>
                    <div class="flex items-center gap-2 text-[12px] font-medium text-neutral-500 mt-0.5">
                        <span class="tabular-nums">{{ $ord->created_at->format('d M Y, H:i') }}</span>
                        <span>&bull;</span>
                        <span class="font-semibold text-[#171717]">{{ strtoupper($ord->payment_method) }}</span>
                    </div>
                </div>
                @if($isPaid)
                    <span class="px-2.5 py-1 rounded-md font-bold text-[12px] bg-[#418b24] text-white tracking-wide inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>LUNAS</span>
                    </span>
                @elseif($isCancelled)
                    <span class="px-2.5 py-1 rounded-md font-bold text-[12px] bg-neutral-600 text-white tracking-wide inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span>CANCELLED</span>
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-md font-bold text-[12px] bg-[#870903] text-white tracking-wide inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>BELUM LUNAS</span>
                    </span>
                @endif
            </div>

            <!-- Items Summary -->
            <div class="bg-[#F7F7F5] rounded-lg p-3 space-y-2 border border-neutral-100">
                @foreach($ord->items as $item)
                    <div class="flex flex-wrap justify-between items-center text-[14px] gap-2">
                        <span class="font-medium text-[#171717] leading-snug break-words">
                            {{ $item->product_name }} <span class="text-neutral-500 tabular-nums">&times; {{ $item->quantity }}</span>
                        </span>
                        <span class="font-semibold text-[#171717] tabular-nums">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </span>
                    </div>
                @endforeach
            </div>

            @if($isPending)
                <div class="space-y-2" x-data="{ showQris: false }">
                    <div class="bg-[#f9dd9c]/35 border border-[#870903]/20 rounded-lg px-3 py-2 text-[13px] font-medium text-[#870903] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Menunggu konfirmasi pelunasan dari Seller / Kasir toko.</span>
                        </div>
                        @if($ord->payment_method === 'qris')
                            <button
                                type="button"
                                @click="showQris = !showQris"
                                class="bg-[#1a4734] text-[#f9dd9c] px-2.5 py-1 rounded-md font-bold text-[12px] inline-flex items-center gap-1 flex-shrink-0 hover:opacity-95"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h2m2-3h2v6h-6v-2m0-2h2"/>
                                </svg>
                                <span x-text="showQris ? 'Tutup QRIS' : 'Lihat QRIS'">Lihat QRIS</span>
                            </button>
                        @endif
                    </div>

                    @if($ord->payment_method === 'qris')
                        <div x-show="showQris" x-cloak>
                            <x-qris-payment-panel role="user" :compact="true" />
                        </div>
                    @endif
                </div>
            @elseif($isCancelled)
                <div class="bg-neutral-100 border border-neutral-200 rounded-lg px-3 py-2 text-[13px] font-medium text-neutral-600 flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Pesanan dibatalkan pada {{ $ord->updated_at->format('d M Y, H:i') }}. Stok produk sudah dikembalikan ke toko.</span>
                </div>
            @endif

            <!-- Footer: Total & Action Buttons -->
            <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[12px] text-neutral-500 block font-medium">
                        {{ $isPaid ? 'Total Pembayaran' : ($isCancelled ? 'Total Dibatalkan' : 'Total Tagihan') }}
                    </span>
                    <span class="text-[19px] font-extrabold tabular-nums {{ $isCancelled ? 'line-through text-neutral-400' : 'text-[#e90c00]' }}">
                        Rp {{ number_format($ord->total_amount, 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($isPending)
                        <button
                            type="button"
                            data-order="{{ $orderPayload }}"
                            @click="openCancelModal($el)"
                            class="bg-[#870903]/10 border border-[#870903]/30 text-[#870903] hover:bg-[#870903] hover:text-white active:scale-[0.98] px-3.5 min-h-[42px] py-2 rounded-lg font-bold text-[13px] inline-flex items-center gap-1.5 transition-all"
                        >
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span>Batalkan</span>
                        </button>
                    @endif

                    @if(!$isCancelled)
                        <button
                            type="button"
                            data-download-url="{{ route('user.receipt', $ord->id) }}"
                            data-order="{{ $orderPayload }}"
                            @click="handleDownloadReceipt($el)"
                            class="bg-[#1a4734] text-white hover:opacity-95 active:scale-[0.98] px-4 min-h-[42px] py-2 rounded-lg font-semibold text-[14px] inline-flex items-center gap-1.5 transition-all"
                            title="Unduh Struk Resmi Laris Selalu Rejeki"
                        >
                            <svg class="w-4 h-4 text-[#f9dd9c] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Download Struk</span>
                        </button>

                        <button
                            type="button"
                            x-cloak
                            x-show="printerConnected"
                            data-download-url="{{ route('user.receipt', $ord->id) }}"
                            @click="handlePrintReceipt($el)"
                            class="bg-[#f9dd9c] text-[#1a4734] hover:opacity-95 active:scale-[0.98] px-3 min-h-[42px] py-2 rounded-lg font-bold text-[13px] inline-flex items-center gap-1 transition-all"
                            title="Cetak lewat Printer Terpasang"
                        >
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            <span>Cetak</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="bg-white p-8 rounded-xl border border-neutral-200 text-center my-4">
            <div class="w-14 h-14 bg-[#f9dd9c]/60 rounded-full mx-auto flex items-center justify-center mb-3 text-[#1a4734]">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="font-bold text-[18px] text-[#171717]">Belum Ada Riwayat Pesanan</p>
            <p class="text-[14px] text-neutral-500 leading-relaxed mt-1.5 mb-5">Pesanan yang Anda buat akan tercatat secara rapi di sini.</p>
            <a href="{{ route('user.shop') }}" class="inline-flex items-center justify-center bg-[#418b24] text-white px-5 min-h-[44px] py-2.5 rounded-lg font-semibold text-[15px] active:scale-[0.99] transition-all">
                Mulai Belanja
            </a>
        </div>
    @endforelse

    <!-- Modal Konfirmasi Pembatalan Pesanan -->
    <div
        x-cloak
        x-show="cancelModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="cancelModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[400px] rounded-xl overflow-hidden text-[#171717]">
            <div class="bg-[#870903] text-white px-5 py-4 flex items-center justify-between">
                <h3 class="font-bold text-[17px] tracking-tight">Batalkan Pesanan?</h3>
                <button type="button" @click="cancelModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <template x-if="cancelOrder">
                <form :action="'{{ url('user/orders') }}/' + cancelOrder.id + '/cancel'" method="POST" class="p-5 space-y-4">
                    @csrf

                    <div class="bg-[#f9dd9c]/35 border border-[#870903]/20 rounded-xl p-3.5 space-y-1.5">
                        <div class="flex justify-between items-center text-[13px] text-neutral-600">
                            <span>No. Pesanan</span>
                            <span class="font-bold text-[#1a4734] tabular-nums" x-text="'#' + cancelOrder.order_number"></span>
                        </div>
                        <div class="flex justify-between items-center pt-1.5 border-t border-[#1a4734]/10">
                            <span class="font-bold text-[14px] text-[#1a4734]">Total Tagihan</span>
                            <span class="font-extrabold text-[18px] text-[#e90c00] tabular-nums" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(cancelOrder.total_amount)"></span>
                        </div>
                    </div>

                    <p class="text-[13px] text-neutral-600 leading-relaxed">
                        Pesanan yang belum terbayar ini akan dibatalkan dan masuk ke riwayat pembatalan. Stok barang akan dikembalikan otomatis ke toko.
                    </p>

                    <div class="flex gap-2.5 pt-1">
                        <button
                            type="submit"
                            class="flex-1 bg-[#870903] text-white min-h-[44px] py-2.5 px-4 rounded-lg font-bold text-[14px] hover:opacity-95 active:scale-[0.99] transition-all"
                        >
                            Ya, Batalkan Pesanan
                        </button>
                        <button
                            type="button"
                            @click="cancelModal = false"
                            class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[44px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200"
                        >
                            Kembali
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
