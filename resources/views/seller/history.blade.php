@extends('layouts.mobile', ['title' => 'Riwayat Penjualan & Struk - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div
    class="pb-2 space-y-4"
    @if($highlightOrder)
        data-auto-highlight-url="{{ route('seller.receipt', $highlightOrder->id) }}"
        data-auto-highlight-order="{{ json_encode($highlightOrder->toReceiptPayload()) }}"
    @endif
    x-data="lsrHistoryController()"
>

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

    <!-- Filter Status Pembayaran & Cancelled -->
    <div class="grid grid-cols-2 gap-1.5 bg-[#1a4734] p-1.5 rounded-xl">
        <a
            href="{{ route('seller.history') }}"
            class="text-center min-h-[40px] px-2 py-1.5 text-[13px] rounded-lg transition-colors flex items-center justify-center gap-1 tabular-nums {{ empty($statusFilter) ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            <span>Semua</span>
            <span class="opacity-85">({{ $totalCount ?? $orders->count() }})</span>
        </a>
        <a
            href="{{ route('seller.history', ['status' => 'pending']) }}"
            class="text-center min-h-[40px] px-2 py-1.5 text-[13px] rounded-lg transition-colors flex items-center justify-center gap-1 tabular-nums {{ ($statusFilter ?? null) === 'pending' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            <span>Belum Lunas</span>
            @if(($unpaidCount ?? 0) > 0)
                <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full text-[11px] font-bold bg-[#e90c00] text-white">
                    {{ $unpaidCount }}
                </span>
            @endif
        </a>
        <a
            href="{{ route('seller.history', ['status' => 'paid']) }}"
            class="text-center min-h-[40px] px-2 py-1.5 text-[13px] rounded-lg transition-colors flex items-center justify-center gap-1 tabular-nums {{ ($statusFilter ?? null) === 'paid' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            <span>Lunas</span>
            <span class="opacity-85">({{ $paidCount ?? 0 }})</span>
        </a>
        <a
            href="{{ route('seller.history', ['status' => 'cancelled']) }}"
            class="text-center min-h-[40px] px-2 py-1.5 text-[13px] rounded-lg transition-colors flex items-center justify-center gap-1 tabular-nums {{ ($statusFilter ?? null) === 'cancelled' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            <span>Cancelled</span>
            @if(($cancelledCount ?? 0) > 0)
                <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full text-[11px] font-bold bg-[#870903] text-white">
                    {{ $cancelledCount }}
                </span>
            @else
                <span class="opacity-85">(0)</span>
            @endif
        </a>
    </div>

    <!-- Printer Connection Bar & Modal -->
    @include('partials.printer-controls')

    <!-- Struk Digital Sesaat Setelah Transaksi Kasir / Pelunasan Berhasil -->
    @if($highlightOrder)
        @php $highlightPayload = json_encode($highlightOrder->toReceiptPayload()); @endphp
        <div class="bg-white border-2 border-[#418b24] p-4 rounded-xl space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-100">
                <span class="text-[15px] font-bold text-[#418b24] flex items-center gap-1.5">
                    <svg class="w-5 h-5 text-[#418b24] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ $highlightOrder->source === 'pos_cashier' ? 'Struk Kasir Diterbitkan' : 'Pesanan Telah Dilunaskan' }}</span>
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

            <div class="flex gap-2">
                <button
                    type="button"
                    data-download-url="{{ route('seller.receipt', $highlightOrder->id) }}"
                    data-order="{{ $highlightPayload }}"
                    @click="handleDownloadReceipt($el)"
                    class="flex-1 bg-[#1a4734] text-white min-h-[44px] py-2.5 px-4 rounded-lg font-semibold text-[14px] flex items-center justify-center gap-2 hover:opacity-95 active:scale-[0.99] transition-all"
                >
                    <svg class="w-5 h-5 text-[#f9dd9c] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Download Struk Pembayaran (PDF)</span>
                </button>
                <button
                    type="button"
                    x-cloak
                    x-show="printerConnected"
                    data-download-url="{{ route('seller.receipt', $highlightOrder->id) }}"
                    @click="handlePrintReceipt($el)"
                    class="bg-[#f9dd9c] text-[#1a4734] min-h-[44px] px-3.5 rounded-lg font-bold text-[13px] flex items-center justify-center gap-1.5 hover:opacity-95"
                >
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.85" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak</span>
                </button>
            </div>
        </div>
    @endif

    <!-- All Orders List -->
    <div class="space-y-3">
        @forelse($orders as $ord)
            @php
                $isPaid = $ord->status === 'paid';
                $isCancelled = $ord->status === 'cancelled';
                $isPending = $ord->status === 'pending';
                $orderPayload = json_encode($ord->toReceiptPayload());
            @endphp
            <div class="bg-white rounded-xl border {{ $isPaid ? 'border-neutral-200' : ($isCancelled ? 'border-neutral-300 bg-neutral-50/75' : 'border-[#870903]/40 bg-[#870903]/[0.02]') }} p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-100">
                    <div>
                        <span class="font-bold text-[15px] text-[#1a4734] tabular-nums block">#{{ $ord->order_number }}</span>
                        <div class="flex flex-wrap items-center gap-2 text-[12px] text-neutral-500 mt-0.5">
                            <span class="font-medium tabular-nums">{{ $ord->created_at->format('d/m/Y H:i') }}</span>
                            <span>&bull;</span>
                            <span class="font-bold px-2 py-0.5 rounded-md text-[11px] {{ $ord->source === 'pos_cashier' ? 'bg-[#f9dd9c] text-[#1a4734]' : 'bg-[#1a4734]/10 text-[#1a4734]' }}">
                                {{ $ord->source === 'pos_cashier' ? 'Kasir POS' : 'Checkout User' }}
                            </span>
                            <span class="font-bold px-2 py-0.5 rounded-md text-[11px] bg-neutral-100 text-[#171717]">
                                {{ strtoupper($ord->payment_method) }}
                            </span>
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

                <div class="bg-[#F7F7F5] rounded-lg p-3 text-[14px] space-y-1.5 border border-neutral-100">
                    <div class="flex flex-wrap justify-between gap-2 text-[13px] text-neutral-600 pb-1 border-b border-neutral-200/70">
                        <span>Pelanggan: <span class="font-semibold text-[#171717]">{{ $ord->customer_name ?: ($ord->user?->name ?? 'Walk-In') }}</span></span>
                        @if($ord->seller)
                            <span>Seller: <span class="font-semibold text-[#1a4734]">{{ $ord->seller->name }}</span></span>
                        @endif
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

                @if($isCancelled)
                    <div class="bg-neutral-100 border border-neutral-200 rounded-lg px-3 py-2 text-[12px] font-medium text-neutral-600 flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Dibatalkan oleh pembeli pada {{ $ord->updated_at->format('d/m/Y H:i') }}. Stok barang sudah dikembalikan.</span>
                    </div>
                @endif

                <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[12px] text-neutral-500 block font-medium">
                            {{ $isPaid ? 'Total Transaksi' : ($isCancelled ? 'Total Dibatalkan' : 'Total Tagihan') }}
                        </span>
                        <span class="text-[19px] font-extrabold tabular-nums {{ $isCancelled ? 'line-through text-neutral-400' : 'text-[#e90c00]' }}">
                            Rp {{ number_format($ord->total_amount, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($isPending)
                            @if($ord->payment_method === 'cash')
                                <button
                                    type="button"
                                    data-order="{{ json_encode(['id' => $ord->id, 'order_number' => $ord->order_number, 'total_amount' => (float) $ord->total_amount, 'customer_name' => $ord->customer_name ?: ($ord->user?->name ?? 'Pelanggan')]) }}"
                                    @click="openSettleModal($el)"
                                    class="bg-[#418b24] text-white hover:opacity-95 active:scale-[0.98] px-4 min-h-[42px] py-2 rounded-lg font-bold text-[14px] inline-flex items-center gap-1.5 transition-all"
                                >
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>Lunaskan</span>
                                </button>
                            @else
                                <form action="{{ route('seller.orders.mark-paid', $ord->id) }}" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="bg-[#418b24] text-white hover:opacity-95 active:scale-[0.98] px-4 min-h-[42px] py-2 rounded-lg font-bold text-[14px] inline-flex items-center gap-1.5 transition-all"
                                    >
                                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Lunaskan</span>
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if(!$isCancelled)
                            <button
                                type="button"
                                data-download-url="{{ route('seller.receipt', $ord->id) }}"
                                data-order="{{ $orderPayload }}"
                                @click="handleDownloadReceipt($el)"
                                class="{{ $isPaid ? 'bg-[#1a4734] text-white' : 'bg-neutral-100 border border-neutral-300 text-[#171717]' }} hover:opacity-95 active:scale-[0.98] px-3.5 min-h-[42px] py-2 rounded-lg font-semibold text-[13px] inline-flex items-center gap-1.5 transition-all"
                            >
                                <svg class="w-4 h-4 {{ $isPaid ? 'text-[#f9dd9c]' : 'text-[#1a4734]' }} flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Download Struk</span>
                            </button>

                            <button
                                type="button"
                                x-cloak
                                x-show="printerConnected"
                                data-download-url="{{ route('seller.receipt', $ord->id) }}"
                                @click="handlePrintReceipt($el)"
                                class="bg-[#f9dd9c] text-[#1a4734] hover:opacity-95 active:scale-[0.98] px-3 min-h-[42px] py-2 rounded-lg font-bold text-[13px] inline-flex items-center gap-1 transition-all"
                                title="Cetak langsung ke Printer OS"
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
                <p class="font-bold text-[17px] text-[#171717]">
                    {{ ($statusFilter ?? null) === 'cancelled' ? 'Belum Ada Pesanan Cancelled' : 'Belum Ada Riwayat Penjualan' }}
                </p>
                <p class="text-[14px] text-neutral-500 leading-relaxed mt-1">
                    {{ ($statusFilter ?? null) === 'cancelled' ? 'Pesanan yang dibatalkan oleh pembeli akan muncul di tab ini.' : 'Seluruh transaksi kasir dan pesanan pelanggan akan tercatat di sini.' }}
                </p>
            </div>
        @endforelse
    </div>

    <!-- Modal Konfirmasi Pelunasan Tunai Seller -->
    <div
        x-cloak
        x-show="settleModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="settleModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[420px] rounded-xl overflow-hidden text-[#171717]">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between">
                <h3 class="font-bold text-[17px] tracking-tight">Konfirmasi Pelunasan Tunai</h3>
                <button type="button" @click="settleModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <template x-if="settleOrder">
                <form :action="'{{ url('seller/orders') }}/' + settleOrder.id + '/mark-paid'" method="POST" class="p-5 space-y-4">
                    @csrf

                    <div class="bg-[#f9dd9c]/35 border border-[#1a4734]/15 rounded-xl p-3.5 space-y-1.5">
                        <div class="flex justify-between items-center text-[13px] text-neutral-600">
                            <span>No. Pesanan</span>
                            <span class="font-bold text-[#1a4734] tabular-nums" x-text="'#' + settleOrder.order_number"></span>
                        </div>
                        <div class="flex justify-between items-center text-[13px] text-neutral-600">
                            <span>Pelanggan</span>
                            <span class="font-semibold text-[#171717]" x-text="settleOrder.customer_name"></span>
                        </div>
                        <div class="flex justify-between items-center pt-1.5 border-t border-[#1a4734]/10">
                            <span class="font-bold text-[14px] text-[#1a4734]">Total Tagihan</span>
                            <span class="font-extrabold text-[20px] text-[#e90c00] tabular-nums" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(settleOrder.total_amount)"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[14px] font-semibold text-[#171717] mb-1.5">Jumlah Uang Diterima (Rp)</label>
                        <input
                            type="number"
                            name="cash_received"
                            x-model="cashReceived"
                            min="0"
                            step="500"
                            required
                            class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg text-[17px] font-bold text-[#171717] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none"
                        >
                    </div>

                    <div class="flex justify-between items-center text-[14px] bg-[#F7F7F5] px-3.5 py-2.5 rounded-lg border border-neutral-200">
                        <span class="font-semibold text-neutral-600">Kembalian</span>
                        <span class="font-extrabold text-[17px] tabular-nums" :class="isSettleCashSufficient ? 'text-[#418b24]' : 'text-[#870903]'">
                            Rp <span x-text="new Intl.NumberFormat('id-ID').format(settleChange)"></span>
                        </span>
                    </div>

                    <div class="flex gap-2.5 pt-1">
                        <button
                            type="submit"
                            :disabled="!isSettleCashSufficient"
                            class="flex-1 bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-bold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            Konfirmasi Lunas
                        </button>
                        <button
                            type="button"
                            @click="settleModal = false"
                            class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[46px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200"
                        >
                            Batal
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
