@extends('layouts.mobile', ['title' => 'Riwayat Penjualan & Struk - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4">

    <!-- Header -->
    <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200">
        <h2 class="font-bold text-[17px] text-[#1a4734] tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-[#1a4734]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Riwayat Penjualan</span>
        </h2>
        <span class="text-[12px] font-bold px-2.5 py-1 rounded-full bg-[#f9dd9c] text-[#1a4734] tabular-nums">
            {{ $orders->count() }} Transaksi
        </span>
    </div>

    <!-- Struk Digital Sesaat Setelah Transaksi Kasir Berhasil -->
    @if($highlightOrder)
        <div class="bg-white border-2 border-[#418b24] p-4 rounded-xl space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-100">
                <span class="text-[15px] font-bold text-[#418b24] flex items-center gap-1.5">
                    <svg class="w-5 h-5 text-[#418b24] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Struk Kasir Diterbitkan</span>
                </span>
                <span class="text-[12px] font-semibold text-neutral-500 tabular-nums">{{ $highlightOrder->created_at->format('H:i:s') }}</span>
            </div>

            <!-- Struk Thermal Visual Card -->
            <div class="bg-[#F7F7F5] p-3.5 rounded-lg border border-dashed border-neutral-300 font-mono text-[13px] space-y-1.5">
                <div class="text-center font-bold text-[14px] text-[#1a4734]">LARIS SELALU REJEKI</div>
                <div class="text-center text-[12px] text-neutral-500 tabular-nums">No: {{ $highlightOrder->order_number }}</div>
                <div class="border-b border-dashed border-neutral-300 my-2"></div>

                <div class="flex justify-between text-[12px] font-semibold text-neutral-700">
                    <span>Kasir: {{ $highlightOrder->seller?->name ?? 'Kasir POS' }}</span>
                    <span>Plg: {{ $highlightOrder->customer_name }}</span>
                </div>

                <div class="border-b border-dashed border-neutral-300 my-2"></div>

                @foreach($highlightOrder->items as $itm)
                    <div class="flex justify-between text-[13px] text-[#171717]">
                        <span>{{ $itm->product_name }} &times; {{ $itm->quantity }}</span>
                        <span class="font-bold tabular-nums">Rp {{ number_format($itm->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach

                <div class="border-b border-dashed border-neutral-300 my-2"></div>

                <div class="flex justify-between font-bold text-[15px]">
                    <span>TOTAL</span>
                    <span class="text-[#e90c00] tabular-nums">Rp {{ number_format($highlightOrder->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-[12px] text-neutral-600">
                    <span>Metode</span>
                    <span class="font-bold text-[#171717]">{{ strtoupper($highlightOrder->payment_method) }}</span>
                </div>
                @if($highlightOrder->cash_received !== null)
                    <div class="flex justify-between text-[12px] text-neutral-600">
                        <span>Uang Diterima</span>
                        <span class="tabular-nums">Rp {{ number_format($highlightOrder->cash_received, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-[13px] font-bold text-[#418b24]">
                        <span>Kembalian</span>
                        <span class="tabular-nums">Rp {{ number_format($highlightOrder->cash_change ?? 0, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            <a
                href="{{ route('seller.receipt', $highlightOrder->id) }}"
                class="w-full bg-[#1a4734] text-white min-h-[44px] py-2.5 px-4 rounded-lg font-semibold text-[14px] flex items-center justify-center gap-2 hover:opacity-95 active:scale-[0.99] transition-all"
            >
                <svg class="w-5 h-5 text-[#f9dd9c] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Download Struk Pembayaran (PDF)</span>
            </a>
        </div>
    @endif

    <!-- All Orders List -->
    <div class="space-y-3">
        @forelse($orders as $ord)
            <div class="bg-white rounded-xl border border-neutral-200 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-100">
                    <div>
                        <span class="font-bold text-[15px] text-[#1a4734] tabular-nums block">#{{ $ord->order_number }}</span>
                        <div class="flex items-center gap-2 text-[12px] text-neutral-500 mt-0.5">
                            <span class="font-medium tabular-nums">{{ $ord->created_at->format('d/m/Y H:i') }}</span>
                            <span>&bull;</span>
                            <span class="font-bold px-2 py-0.5 rounded-md text-[11px] {{ $ord->source === 'pos_cashier' ? 'bg-[#f9dd9c] text-[#1a4734]' : 'bg-[#1a4734]/10 text-[#1a4734]' }}">
                                {{ $ord->source === 'pos_cashier' ? 'Kasir POS' : 'Checkout User' }}
                            </span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-md font-bold text-[12px] bg-[#418b24] text-white tracking-wide inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>LUNAS</span>
                    </span>
                </div>

                <div class="bg-[#F7F7F5] rounded-lg p-3 text-[14px] space-y-1.5 border border-neutral-100">
                    <div class="text-[13px] text-neutral-600 pb-1 border-b border-neutral-200/70">
                        Pelanggan: <span class="font-semibold text-[#171717]">{{ $ord->customer_name ?: ($ord->user?->name ?? 'Walk-In') }}</span>
                    </div>
                    @foreach($ord->items as $item)
                        <div class="flex justify-between items-center text-[#171717] gap-2">
                            <span class="break-words font-medium">
                                {{ $item->product_name }} <span class="text-neutral-500 tabular-nums">&times; {{ $item->quantity }}</span>
                            </span>
                            <span class="font-semibold tabular-nums flex-shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[12px] text-neutral-500 block font-medium">Total Transaksi</span>
                        <span class="text-[19px] font-extrabold text-[#e90c00] tabular-nums">
                            Rp {{ number_format($ord->total_amount, 0, ',', '.') }}
                        </span>
                    </div>

                    <a
                        href="{{ route('seller.receipt', $ord->id) }}"
                        class="bg-[#1a4734] text-white hover:opacity-95 active:scale-[0.98] px-4 min-h-[42px] py-2 rounded-lg font-semibold text-[14px] inline-flex items-center gap-1.5 transition-all"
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
                <p class="font-bold text-[17px] text-[#171717]">Belum Ada Riwayat Penjualan</p>
                <p class="text-[14px] text-neutral-500 leading-relaxed mt-1">Seluruh transaksi kasir dan pesanan mandiri akan tercatat di sini.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
