@extends('layouts.mobile', ['title' => 'Catatan Keuangan - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="{
    showCreateModal: false,
    showEditModal: false,
    ledgerType: 'expense',
    editData: { id: null, type: 'expense', category: 'Belanja Stok Barang', amount: 0, description: '', transaction_date: '{{ date('Y-m-d') }}' },

    openEdit(l) {
        this.editData = {
            id: l.id,
            type: l.type,
            category: l.category,
            amount: l.amount,
            description: l.description || '',
            transaction_date: l.transaction_date ? l.transaction_date.substring(0, 10) : '{{ date('Y-m-d') }}'
        };
        this.showEditModal = true;
    }
}">

    <!-- Top Action & Header -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-200">
        <div>
            <h2 class="font-bold text-[17px] text-[#1a4734] tracking-tight flex items-center gap-2">
                <svg class="w-5 h-5 text-[#1a4734]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Catatan Keuangan</span>
            </h2>
            <span class="text-[13px] text-neutral-500 font-medium">Pembukuan Kas Toko</span>
        </div>
        <button
            type="button"
            @click="showCreateModal = true"
            class="bg-[#418b24] text-white px-4 min-h-[44px] py-2 rounded-lg font-semibold text-[14px] flex items-center gap-1.5 hover:opacity-95 active:scale-[0.98] transition-all"
        >
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Catatan</span>
        </button>
    </div>

    <!-- Summary Banner (Krem Hangat Selektif untuk Ringkasan Kas) -->
    <div class="bg-[#f9dd9c]/45 p-4 rounded-xl border border-[#1a4734]/15 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[12px] font-bold text-[#1a4734] uppercase tracking-wide block">Saldo Kas Toko</span>
                <span class="text-[24px] font-extrabold tabular-nums tracking-tight {{ $currentBalance >= 0 ? 'text-[#1a4734]' : 'text-[#870903]' }} block mt-0.5">
                    Rp {{ number_format($currentBalance, 0, ',', '.') }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-[#1a4734] text-[#f9dd9c] flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <div class="bg-white rounded-lg p-3 border border-[#418b24]/25">
                <span class="text-[11px] font-bold text-neutral-500 uppercase block">Uang Masuk</span>
                <span class="text-[15px] font-bold text-[#418b24] tabular-nums block mt-0.5 break-words">
                    Rp {{ number_format($accumulatedIncome, 0, ',', '.') }}
                </span>
            </div>
            <div class="bg-white rounded-lg p-3 border border-[#870903]/25">
                <span class="text-[11px] font-bold text-neutral-500 uppercase block">Uang Keluar</span>
                <span class="text-[15px] font-bold text-[#870903] tabular-nums block mt-0.5 break-words">
                    Rp {{ number_format($accumulatedExpense, 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Filter Type Pills -->
    <div class="flex flex-wrap gap-2">
        <a
            href="{{ route('admin.ledger') }}"
            class="px-4 min-h-[38px] py-1.5 rounded-full text-[14px] font-semibold border flex items-center justify-center transition-colors {{ !$typeFilter ? 'bg-[#1a4734] text-[#f9dd9c] border-[#1a4734]' : 'bg-white text-[#171717] border-neutral-200 hover:border-[#1a4734]/40' }}"
        >
            Semua
        </a>
        <a
            href="{{ route('admin.ledger', ['type' => 'income']) }}"
            class="px-4 min-h-[38px] py-1.5 rounded-full text-[14px] font-semibold border flex items-center justify-center transition-colors {{ $typeFilter === 'income' ? 'bg-[#418b24] text-white border-[#418b24]' : 'bg-white text-[#418b24] border-neutral-200 hover:border-[#418b24]/50' }}"
        >
            Uang Masuk
        </a>
        <a
            href="{{ route('admin.ledger', ['type' => 'expense']) }}"
            class="px-4 min-h-[38px] py-1.5 rounded-full text-[14px] font-semibold border flex items-center justify-center transition-colors {{ $typeFilter === 'expense' ? 'bg-[#870903] text-white border-[#870903]' : 'bg-white text-[#870903] border-neutral-200 hover:border-[#870903]/50' }}"
        >
            Uang Keluar
        </a>
    </div>

    <!-- Ledger Entries List -->
    <div class="space-y-3">
        @forelse($ledgers as $l)
            <div class="bg-white p-4 rounded-xl border border-neutral-200">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded-md font-bold text-[11px] uppercase text-white {{ $l->type === 'income' ? 'bg-[#418b24]' : 'bg-[#870903]' }}">
                                {{ $l->type === 'income' ? 'Uang Masuk' : 'Uang Keluar' }}
                            </span>
                            <span class="text-[12px] text-neutral-500 font-medium tabular-nums">{{ $l->transaction_date->format('d/m/Y') }}</span>
                        </div>
                        <h4 class="font-semibold text-[15px] text-[#171717] break-words leading-snug">{{ $l->category }}</h4>
                        @if($l->description)
                            <p class="text-[13px] text-neutral-600 mt-1 leading-relaxed break-words">{{ $l->description }}</p>
                        @endif
                    </div>

                    <div class="text-right flex-shrink-0">
                        <span class="text-[17px] font-bold tabular-nums block {{ $l->type === 'income' ? 'text-[#418b24]' : 'text-[#870903]' }}">
                            {{ $l->type === 'income' ? '+' : '-' }} Rp {{ number_format($l->amount, 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] text-neutral-400 block mt-0.5 font-medium">Oleh: {{ $l->user?->name ?? 'Admin' }}</span>
                    </div>
                </div>

                <!-- Edit and Delete Actions -->
                <div class="mt-3 pt-3 border-t border-neutral-100 flex justify-end gap-2">
                    <button
                        type="button"
                        @click="openEdit({{ json_encode($l) }})"
                        class="bg-[#1a4734] text-white px-3.5 min-h-[38px] py-1.5 rounded-lg font-semibold text-[13px] inline-flex items-center gap-1.5 hover:opacity-95 active:scale-[0.98] transition-all"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                        <span>Ubah</span>
                    </button>

                    <form action="{{ route('admin.ledger.delete', $l->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan keuangan ini?');">
                        @csrf
                        <button
                            type="submit"
                            class="bg-[#870903] text-white px-3.5 min-h-[38px] py-1.5 rounded-lg font-semibold text-[13px] inline-flex items-center gap-1.5 hover:opacity-95 active:scale-[0.98] transition-all"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white p-8 rounded-xl border border-neutral-200 text-center my-4">
                <p class="font-bold text-[17px] text-[#171717]">Belum Ada Catatan Keuangan</p>
                <p class="text-[14px] text-neutral-500 mt-1.5 leading-relaxed">Tekan tombol Tambah Catatan di atas untuk mencatat pemasukan atau pengeluaran.</p>
            </div>
        @endforelse
    </div>

    <!-- CREATE LEDGER MODAL -->
    <div
        x-cloak
        x-show="showCreateModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="showCreateModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[440px] rounded-xl overflow-hidden text-[#171717] max-h-[90dvh] flex flex-col">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between flex-shrink-0">
                <h3 class="font-bold text-[17px] tracking-tight">Tambah Catatan Keuangan</h3>
                <button type="button" @click="showCreateModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form action="{{ route('admin.ledger.store') }}" method="POST" class="p-5 overflow-y-auto space-y-3.5">
                @csrf

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Jenis Transaksi</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="border rounded-lg min-h-[44px] px-3 py-2.5 flex items-center gap-2 cursor-pointer transition-colors" :class="ledgerType === 'income' ? 'border-[#418b24] bg-[#418b24]/[0.07] text-[#418b24]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717]'">
                            <input type="radio" name="type" value="income" x-model="ledgerType" class="w-4 h-4 accent-[#418b24]">
                            <span class="font-bold text-[14px]">UANG MASUK</span>
                        </label>
                        <label class="border rounded-lg min-h-[44px] px-3 py-2.5 flex items-center gap-2 cursor-pointer transition-colors" :class="ledgerType === 'expense' ? 'border-[#870903] bg-[#870903]/[0.07] text-[#870903]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717]'">
                            <input type="radio" name="type" value="expense" x-model="ledgerType" class="w-4 h-4 accent-[#870903]">
                            <span class="font-bold text-[14px]">UANG KELUAR</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Kategori Transaksi</label>
                    <template x-if="ledgerType === 'income'">
                        <select name="category" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                            @foreach($categories['income'] as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </template>
                    <template x-if="ledgerType === 'expense'">
                        <select name="category" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                            @foreach($categories['expense'] as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </template>
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Nominal Jumlah (Rp)</label>
                    <input type="number" name="amount" required min="1" step="100" placeholder="Contoh: 1500000" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-bold text-[18px] text-[#e90c00] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Tanggal Transaksi</label>
                    <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Deskripsi / Keterangan</label>
                    <textarea name="description" rows="2" placeholder="Catatan detail pembukuan..." class="w-full bg-[#F7F7F5] border border-neutral-300 p-3 rounded-lg text-[14px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2.5">
                    <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                        Simpan Catatan
                    </button>
                    <button type="button" @click="showCreateModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[46px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT LEDGER MODAL -->
    <div
        x-cloak
        x-show="showEditModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="showEditModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[440px] rounded-xl overflow-hidden text-[#171717] max-h-[90dvh] flex flex-col">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between flex-shrink-0">
                <h3 class="font-bold text-[17px] tracking-tight">Ubah Catatan Keuangan</h3>
                <button type="button" @click="showEditModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form :action="'{{ url('admin/ledger') }}/' + editData.id + '/update'" method="POST" class="p-5 overflow-y-auto space-y-3.5">
                @csrf

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Jenis Transaksi</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="border rounded-lg min-h-[44px] px-3 py-2.5 flex items-center gap-2 cursor-pointer transition-colors" :class="editData.type === 'income' ? 'border-[#418b24] bg-[#418b24]/[0.07] text-[#418b24]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717]'">
                            <input type="radio" name="type" value="income" x-model="editData.type" class="w-4 h-4 accent-[#418b24]">
                            <span class="font-bold text-[14px]">UANG MASUK</span>
                        </label>
                        <label class="border rounded-lg min-h-[44px] px-3 py-2.5 flex items-center gap-2 cursor-pointer transition-colors" :class="editData.type === 'expense' ? 'border-[#870903] bg-[#870903]/[0.07] text-[#870903]' : 'border-neutral-300 bg-[#F7F7F5] text-[#171717]'">
                            <input type="radio" name="type" value="expense" x-model="editData.type" class="w-4 h-4 accent-[#870903]">
                            <span class="font-bold text-[14px]">UANG KELUAR</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Kategori Transaksi</label>
                    <input type="text" name="category" x-model="editData.category" required class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Nominal Jumlah (Rp)</label>
                    <input type="number" name="amount" x-model="editData.amount" required min="1" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-bold text-[18px] text-[#e90c00] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Tanggal Transaksi</label>
                    <input type="date" name="transaction_date" x-model="editData.transaction_date" required class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Deskripsi / Keterangan</label>
                    <textarea name="description" x-model="editData.description" rows="2" class="w-full bg-[#F7F7F5] border border-neutral-300 p-3 rounded-lg text-[14px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2.5">
                    <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[46px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                        Perbarui Catatan
                    </button>
                    <button type="button" @click="showEditModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[46px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
