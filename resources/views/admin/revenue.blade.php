@extends('layouts.mobile', ['title' => 'Pendapatan Toko - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4">

    <!-- Header -->
    <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200">
        <h2 class="font-bold text-[17px] text-[#1a4734] tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-[#1a4734]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Analitik Pendapatan</span>
        </h2>
    </div>

    <!-- Filter Periode -->
    <div class="grid grid-cols-3 gap-1.5 bg-[#1a4734] p-1 rounded-xl">
        <a
            href="{{ route('admin.revenue', ['period' => '1_week']) }}"
            class="text-center min-h-[42px] py-2 text-[14px] rounded-lg transition-colors flex items-center justify-center {{ $period === '1_week' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            1 Minggu
        </a>
        <a
            href="{{ route('admin.revenue', ['period' => '1_month']) }}"
            class="text-center min-h-[42px] py-2 text-[14px] rounded-lg transition-colors flex items-center justify-center {{ $period === '1_month' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            1 Bulan
        </a>
        <a
            href="{{ route('admin.revenue', ['period' => '1_year']) }}"
            class="text-center min-h-[42px] py-2 text-[14px] rounded-lg transition-colors flex items-center justify-center {{ $period === '1_year' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium' }}"
        >
            1 Tahun
        </a>
    </div>

    <!-- Analytics Cards -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Keuntungan Bersih (Net Profit) -->
        <div class="col-span-2 bg-[#1a4734] text-white p-4 rounded-xl">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-[12px] font-bold text-[#f9dd9c] uppercase tracking-wide block">
                        Keuntungan Bersih (Net Profit)
                    </span>
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <span class="text-[26px] font-extrabold tabular-nums tracking-tight {{ $netProfit >= 0 ? 'text-white' : 'text-[#f9dd9c]' }} break-words">
                            Rp {{ number_format($netProfit, 0, ',', '.') }}
                        </span>
                        @if($netProfit < 0)
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-[#e90c00] text-white uppercase">Defisit</span>
                        @endif
                    </div>
                </div>
                <div class="w-11 h-11 rounded-lg bg-[#f9dd9c] text-[#1a4734] flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
            </div>
            <p class="text-[13px] text-white/75 mt-2.5 leading-relaxed">
                Akumulasi laba bersih pada periode {{ $period === '1_week' ? '7 hari terakhir' : ($period === '1_month' ? '30 hari terakhir' : '1 tahun terakhir') }}.
            </p>
        </div>

        <!-- Total Pendapatan / Pemasukan -->
        <div class="bg-white p-3.5 rounded-xl border border-neutral-200 border-t-4 border-t-[#418b24]">
            <span class="text-[11px] font-bold text-neutral-500 uppercase tracking-wide block">Total Pemasukan</span>
            <span class="text-[18px] font-extrabold text-[#418b24] tabular-nums block mt-1 break-words">
                Rp {{ number_format($totalIncome, 0, ',', '.') }}
            </span>
            <span class="text-[12px] text-neutral-500 mt-1 block font-medium">Penjualan &amp; Modal</span>
        </div>

        <!-- Total Pengeluaran -->
        <div class="bg-white p-3.5 rounded-xl border border-neutral-200 border-t-4 border-t-[#870903]">
            <span class="text-[11px] font-bold text-neutral-500 uppercase tracking-wide block">Total Pengeluaran</span>
            <span class="text-[18px] font-extrabold text-[#870903] tabular-nums block mt-1 break-words">
                Rp {{ number_format($totalExpense, 0, ',', '.') }}
            </span>
            <span class="text-[12px] text-neutral-500 mt-1 block font-medium">Belanja Stok Toko</span>
        </div>
    </div>

    <!-- Riwayat Transaksi Penjualan -->
    <div class="bg-white rounded-xl border border-neutral-200 p-4">
        <div class="flex items-center justify-between pb-2.5 mb-1 border-b border-neutral-100">
            <h3 class="font-bold text-[16px] text-[#1a4734] tracking-tight">Riwayat Transaksi Penjualan</h3>
            <span class="text-[12px] font-bold px-2.5 py-0.5 rounded-full bg-[#f9dd9c] text-[#1a4734] tabular-nums">{{ $orders->count() }} Transaksi</span>
        </div>

        <div class="divide-y divide-neutral-100 max-h-96 overflow-y-auto pr-0.5">
            @forelse($orders as $ord)
                <div class="py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#1a4734] text-[15px] tabular-nums">#{{ $ord->order_number }}</span>
                        <span class="font-bold text-[16px] tabular-nums {{ $ord->status === 'cancelled' ? 'line-through text-neutral-400' : 'text-[#418b24]' }}">
                            Rp {{ number_format($ord->total_amount, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between text-[12px] text-neutral-500 mt-1 gap-1.5">
                        <span class="font-medium tabular-nums">{{ $ord->created_at->format('d/m/Y H:i') }}</span>
                        <div class="flex items-center gap-1.5">
                            @if($ord->status === 'paid')
                                <span class="px-2 py-0.5 rounded-md font-bold text-[11px] text-white bg-[#418b24]">LUNAS</span>
                            @elseif($ord->status === 'cancelled')
                                <span class="px-2 py-0.5 rounded-md font-bold text-[11px] text-white bg-neutral-600">CANCELLED</span>
                            @else
                                <span class="px-2 py-0.5 rounded-md font-bold text-[11px] text-white bg-[#870903]">BELUM LUNAS</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-md font-bold text-[11px] {{ $ord->source === 'pos_cashier' ? 'bg-[#f9dd9c] text-[#1a4734]' : 'bg-[#1a4734]/10 text-[#1a4734]' }}">
                                {{ $ord->source === 'pos_cashier' ? 'Kasir POS' : 'User Checkout' }}
                            </span>
                        </div>
                    </div>

                    <div class="text-[13px] text-neutral-600 mt-1.5 flex flex-wrap justify-between gap-1">
                        <span>Plg: <strong class="text-[#171717] font-semibold">{{ $ord->customer_name ?: ($ord->user?->name ?? 'Walk-In') }}</strong></span>
                        <span>Kasir: <strong class="text-[#171717] font-semibold">{{ $ord->seller?->name ?? 'Sistem' }}</strong></span>
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-[14px] text-neutral-500 font-medium">
                    Belum ada riwayat transaksi pada periode ini.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
