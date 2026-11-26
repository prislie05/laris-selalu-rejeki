@extends('layouts.mobile', ['title' => 'Admin & Manajemen - Laris Selalu Rejeki', 'pageBg' => '#F7F7F5'])

@section('content')
<div class="pb-2 space-y-4" x-data="{
    currentTab: 'accounts',
    roleModal: false,
    selectedUser: null,

    openRoleModal(user) {
        this.selectedUser = user;
        this.roleModal = true;
    }
}">

    <!-- Sub-tab Navigation -->
    <div class="grid grid-cols-2 gap-1.5 bg-[#1a4734] p-1 rounded-xl">
        <button
            type="button"
            @click="currentTab = 'accounts'"
            :class="currentTab === 'accounts' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium'"
            class="min-h-[44px] px-3 py-2 text-[15px] rounded-lg transition-colors flex items-center justify-center gap-2"
        >
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span>Akun User</span>
        </button>
        <button
            type="button"
            @click="currentTab = 'warnings'"
            :class="currentTab === 'warnings' ? 'bg-[#f9dd9c] text-[#1a4734] font-bold' : 'text-white/80 hover:text-white font-medium'"
            class="min-h-[44px] px-3 py-2 text-[15px] rounded-lg transition-colors flex items-center justify-center gap-2"
        >
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>Stok Kritis</span>
            @if($lowStockProducts->count() > 0)
                <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold bg-[#e90c00] text-white tabular-nums">
                    {{ $lowStockProducts->count() }}
                </span>
            @endif
        </button>
    </div>

    <!-- SUB-TAB 1: MANAJEMEN AKUN REAL-TIME -->
    <div x-show="currentTab === 'accounts'" class="space-y-3">
        <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200">
            <h3 class="font-bold text-[16px] text-[#1a4734] tracking-tight">Daftar Akun Terdaftar</h3>
            <span class="text-[12px] font-bold px-2.5 py-0.5 rounded-full bg-[#f9dd9c] text-[#1a4734] tabular-nums">{{ $users->count() }} Akun</span>
        </div>

        @foreach($users as $u)
            <div class="bg-white p-4 rounded-xl border {{ $u->is_banned ? 'border-[#870903]/45 bg-[#870903]/[0.03]' : 'border-neutral-200' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase text-white {{ $u->role === 'admin' ? 'bg-[#870903]' : ($u->role === 'seller' ? 'bg-[#e90c00]' : 'bg-[#418b24]') }}">
                                {{ $u->role }}
                            </span>
                            @if($u->is_banned)
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase bg-[#870903] text-white">
                                    BANNED
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase bg-[#418b24]/15 text-[#418b24]">
                                    Aktif
                                </span>
                            @endif
                        </div>
                        <h4 class="font-semibold text-[16px] text-[#171717] break-words leading-snug">{{ $u->name }}</h4>
                        <p class="text-[14px] text-neutral-600 break-words mt-0.5">{{ $u->email }}</p>
                        @if($u->phone)
                            <p class="text-[13px] text-neutral-500 font-medium tabular-nums mt-0.5">Telp: {{ $u->phone }}</p>
                        @endif
                    </div>

                    <div class="text-right text-[12px] text-neutral-400 font-semibold tabular-nums flex-shrink-0">
                        #{{ $u->id }}
                    </div>
                </div>

                <!-- Admin Action Buttons for Account Management -->
                @if($u->id !== Auth::id())
                    <div class="mt-3.5 pt-3 border-t border-neutral-100 grid grid-cols-3 gap-2 text-center">
                        <!-- 1. Ubah Role -->
                        <button
                            type="button"
                            @click="openRoleModal({{ json_encode($u) }})"
                            class="bg-[#1a4734] text-white min-h-[40px] py-2 px-2 rounded-lg font-semibold text-[13px] flex items-center justify-center hover:opacity-95 active:scale-[0.98] transition-all"
                        >
                            <span>Ubah Role</span>
                        </button>

                        <!-- 2. Ban / Unban -->
                        <form action="{{ route('admin.users.ban', $u->id) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="w-full min-h-[40px] py-2 px-2 rounded-lg font-semibold text-[13px] text-white {{ $u->is_banned ? 'bg-[#418b24]' : 'bg-[#e90c00]' }} hover:opacity-95 active:scale-[0.98] transition-all"
                            >
                                {{ $u->is_banned ? 'Buka Ban' : 'Ban Akun' }}
                            </button>
                        </form>

                        <!-- 3. Hapus Akun -->
                        <form action="{{ route('admin.users.delete', $u->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $u->name }} secara permanen?');">
                            @csrf
                            <button
                                type="submit"
                                class="w-full bg-[#870903] text-white min-h-[40px] py-2 px-2 rounded-lg font-semibold text-[13px] hover:opacity-95 active:scale-[0.98] transition-all"
                            >
                                Hapus
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mt-3 pt-2.5 border-t border-neutral-100 text-center">
                        <span class="text-[13px] text-neutral-500 font-medium">(Akun Anda Sendiri)</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- SUB-TAB 2: PERINGATAN STOK KRITIS / MENIPIS -->
    <div x-show="currentTab === 'warnings'" class="space-y-3">
        <div class="bg-[#f9dd9c]/40 border border-[#870903]/25 rounded-xl p-3.5 flex items-center justify-between gap-2">
            <h3 class="font-bold text-[15px] text-[#870903] flex items-center gap-2">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Peringatan Stok Kritis (&le; 5)</span>
            </h3>
            <span class="text-[12px] font-bold text-[#870903] tabular-nums flex-shrink-0">{{ $lowStockProducts->count() }} Barang</span>
        </div>

        @forelse($lowStockProducts as $low)
            <div class="bg-white p-3.5 rounded-xl border border-neutral-200 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <x-product-thumb :src="$low->image_url" :alt="$low->name" size="w-16 h-16" :out-of-stock="$low->stock <= 0" />

                    <div class="min-w-0 flex-1">
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-[#f9dd9c]/60 text-[#1a4734]">
                            {{ $low->category }}
                        </span>
                        <h4 class="font-semibold text-[15px] text-[#171717] break-words mt-1 leading-snug">{{ $low->name }}</h4>
                        <span class="font-bold text-[16px] text-[#e90c00] tabular-nums mt-0.5 block">Rp {{ number_format($low->price, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="text-right flex-shrink-0 flex flex-col items-end gap-2">
                    <span class="px-2.5 py-1 rounded-md text-[12px] font-bold uppercase text-white tabular-nums {{ $low->stock <= 0 ? 'bg-[#870903]' : 'bg-[#e90c00]' }}">
                        {{ $low->stock <= 0 ? 'HABIS (0)' : 'Sisa ' . $low->stock }}
                    </span>
                    <a href="{{ route('seller.products') }}" class="text-[13px] font-semibold text-[#1a4734] hover:underline inline-flex items-center gap-1">
                        <span>Restock</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white p-8 rounded-xl border border-neutral-200 text-center my-4">
                <div class="w-12 h-12 rounded-full bg-[#418b24]/15 text-[#418b24] mx-auto flex items-center justify-center mb-2">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="font-bold text-[17px] text-[#418b24]">Semua Stok Barang Aman &amp; Tercukupi</p>
            </div>
        @endforelse
    </div>

    <!-- UBAH ROLE MODAL -->
    <div
        x-cloak
        x-show="roleModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
        @click.self="roleModal = false"
    >
        <div class="bg-white border border-neutral-200 w-full max-w-[420px] rounded-xl overflow-hidden text-[#171717]">
            <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between">
                <h3 class="font-bold text-[17px] tracking-tight">Ubah Hak Akses / Role</h3>
                <button type="button" @click="roleModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <template x-if="selectedUser">
                <form :action="'{{ url('admin/users') }}/' + selectedUser.id + '/role'" method="POST" class="p-5 space-y-4">
                    @csrf
                    <div class="bg-[#F7F7F5] border border-neutral-200 rounded-lg p-3">
                        <span class="text-[12px] text-neutral-500 font-medium block">Pengguna</span>
                        <span class="font-bold text-[16px] text-[#171717]" x-text="selectedUser.name"></span>
                    </div>

                    <div>
                        <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Pilih Role Baru</label>
                        <select name="role" x-model="selectedUser.role" class="w-full h-11 bg-[#F7F7F5] border border-neutral-300 px-3.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none">
                            <option value="user">User (Pelanggan Biasa)</option>
                            <option value="seller">Seller (Kasir POS &amp; Toko)</option>
                            <option value="admin">Admin (Akses Penuh Keuangan &amp; Sistem)</option>
                        </select>
                    </div>

                    <div class="pt-1 flex gap-2.5">
                        <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[44px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                            Simpan Role
                        </button>
                        <button type="button" @click="roleModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[44px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                            Batal
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
