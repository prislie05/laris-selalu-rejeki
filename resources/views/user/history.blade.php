@extends('layouts.mobile', ['title' => 'Riwayat Pesanan - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4">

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

    @forelse($orders as $ord)
        @php $isPaid = $ord->status === 'paid'; @endphp
        <div class="bg-white rounded-xl border {{ $isPaid ? 'border-neutral-200' : 'border-[#870903]/35' }} p-4 space-y-3">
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

            @if(!$isPaid)
                <div class="bg-[#f9dd9c]/35 border border-[#870903]/20 rounded-lg px-3 py-2 text-[13px] font-medium text-[#870903] flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Menunggu konfirmasi pelunasan dari Seller / Kasir toko.</span>
                </div>
            @endif

            <!-- Footer: Total & Download Struk Button -->
            <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[12px] text-neutral-500 block font-medium">{{ $isPaid ? 'Total Pembayaran' : 'Total Tagihan' }}</span>
                    <span class="text-[19px] font-extrabold text-[#e90c00] tabular-nums">
                        Rp {{ number_format($ord->total_amount, 0, ',', '.') }}
                    </span>
                </div>

                <a
                    href="{{ route('user.receipt', $ord->id) }}"
                    class="bg-[#1a4734] text-white hover:opacity-95 active:scale-[0.98] px-4 min-h-[42px] py-2 rounded-lg font-semibold text-[14px] inline-flex items-center gap-1.5 transition-all"
                    title="Unduh Struk Resmi Laris Selalu Rejeki"
                >
                    <svg class="w-4 h-4 text-[#f9dd9c] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Download Struk</span>
                </a>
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

</div>
@endsection
