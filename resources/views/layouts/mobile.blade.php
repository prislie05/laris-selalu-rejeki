<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ $title ?? 'Laris Selalu Rejeki' }}</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $pageBg = $pageBg ?? (Auth::check() ? '#F7F7F5' : '#f9dd9c');
    @endphp

    <style>
        html, body {
            height: 100%;
            min-height: 100%;
            min-height: 100dvh;
            background-color: {{ $pageBg }};
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
        }
        [x-cloak] { display: none !important; }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="text-[#171717] antialiased min-h-[100dvh] flex flex-col" style="background-color: {{ $pageBg }};" x-data="{ showProfileModal: false }">

    <!-- Fluid Commercial Mobile Container -->
    <div class="w-full max-w-[480px] min-h-[100dvh] mx-auto overflow-x-hidden flex flex-col justify-between border-x border-[#1a4734]/15 relative" style="min-height: 100dvh; background-color: {{ $pageBg }};">

        <!-- Top App Bar -->
        <header class="w-full bg-[#1a4734] text-white px-4 py-3 sticky top-0 z-30 flex items-center justify-between border-b border-[#143728]">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-[#f9dd9c] text-[#1a4734] font-extrabold text-xs tracking-tight flex items-center justify-center flex-shrink-0">
                        LSR
                    </span>
                    <span class="font-bold text-[18px] tracking-tight text-white truncate">
                        Laris Selalu Rejeki
                    </span>
                </a>
                <span class="text-[11px] px-2 py-0.5 rounded-md font-bold uppercase tracking-wide flex-shrink-0 {{ Auth::user()?->role === 'admin' ? 'bg-[#870903] text-white' : (Auth::user()?->role === 'seller' ? 'bg-[#e90c00] text-white' : 'bg-[#418b24] text-white') }}">
                    {{ Auth::user()?->role ?? 'Tamu' }}
                </span>
            </div>

            @auth
            <!-- Menu Profil di Pojok Kanan Atas -->
            <button
                type="button"
                @click="showProfileModal = true"
                class="w-10 h-10 rounded-full bg-[#f9dd9c] text-[#1a4734] flex items-center justify-center border border-white/70 hover:opacity-90 active:scale-95 transition-transform flex-shrink-0 ml-2"
                title="Profil Saya"
                aria-label="Profil Akun"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#1a4734]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </button>
            @else
            <a href="{{ route('login') }}" class="text-sm font-semibold bg-[#418b24] text-white px-3.5 py-2 rounded-lg">
                Login
            </a>
            @endauth
        </header>

        <!-- Flash Notifications -->
        @if(session('success') || session('error') || $errors->any())
        <div class="w-full px-4 pt-3 space-y-2">
            @if(session('success'))
                <div class="bg-[#418b24] text-white px-3.5 py-3 rounded-xl text-[14px] font-medium flex items-start gap-2.5">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="leading-snug break-words">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="bg-[#870903] text-white px-3.5 py-3 rounded-xl text-[14px] font-medium flex items-start gap-2.5">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="leading-snug break-words">{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-[#870903] text-white px-3.5 py-3 rounded-xl text-[14px] font-medium">
                    <p class="font-bold text-[15px] mb-1 flex items-center gap-1.5">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Perhatian</span>
                    </p>
                    <ul class="list-disc list-inside space-y-0.5 pl-1 text-[14px]">
                        @foreach($errors->all() as $err)
                            <li class="leading-snug">{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        @endif

        <!-- Main Content Area -->
        <main class="flex-1 w-full px-4 pt-3 flex flex-col">
            @yield('content')

            @auth
            <!-- Safe bottom spacer above fixed Bottom Navigation Bar -->
            <div class="h-24 w-full flex-shrink-0 pointer-events-none" aria-hidden="true"></div>
            @endauth
        </main>

        <!-- Bottom Navigation Bar (3 Menu Khusus Tiap Role) -->
        @auth
        <nav class="fixed bottom-0 left-0 right-0 w-full max-w-[480px] mx-auto bg-[#1a4734] border-t border-[#143728] z-40">
            <div class="grid grid-cols-3 h-[68px]">
                @if(Auth::user()->isUser())
                    <!-- USER MENU 1: Belanja -->
                    @php $isShop = request()->routeIs('user.shop'); @endphp
                    <a href="{{ route('user.shop') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isShop ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isShop ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Belanja</span>
                    </a>

                    <!-- USER MENU 2: Keranjang -->
                    @php
                        $isCart = request()->routeIs('user.cart');
                        $cartQty = \App\Models\Cart::where('user_id', Auth::id())->sum('quantity');
                    @endphp
                    <a href="{{ route('user.cart') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5 relative">
                        <span class="relative px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isCart ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            @if($cartQty > 0)
                                <span class="absolute -top-1 right-1 bg-[#e90c00] text-white text-[10px] font-bold tabular-nums min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center ring-2 {{ $isCart ? 'ring-[#f9dd9c]' : 'ring-[#1a4734]' }}">
                                    {{ $cartQty > 99 ? '99+' : $cartQty }}
                                </span>
                            @endif
                        </span>
                        <span class="text-xs leading-none {{ $isCart ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Keranjang</span>
                    </a>

                    <!-- USER MENU 3: History -->
                    @php $isHist = request()->routeIs('user.history'); @endphp
                    <a href="{{ route('user.history') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isHist ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isHist ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">History</span>
                    </a>

                @elseif(Auth::user()->isSeller())
                    <!-- SELLER MENU 1: Toko -->
                    @php $isShop = request()->routeIs('seller.shop'); @endphp
                    <a href="{{ route('seller.shop') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isShop ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isShop ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Toko</span>
                    </a>

                    <!-- SELLER MENU 2: Edit -->
                    @php $isEdit = request()->routeIs('seller.products'); @endphp
                    <a href="{{ route('seller.products') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isEdit ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isEdit ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Edit</span>
                    </a>

                    <!-- SELLER MENU 3: History -->
                    @php
                        $isHist = request()->routeIs('seller.history');
                        $unpaidBadge = \App\Models\Order::where('status', 'pending')->count();
                    @endphp
                    <a href="{{ route('seller.history') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5 relative">
                        <span class="relative px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isHist ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            @if($unpaidBadge > 0)
                                <span class="absolute -top-1 right-1 bg-[#e90c00] text-white text-[10px] font-bold tabular-nums min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center ring-2 {{ $isHist ? 'ring-[#f9dd9c]' : 'ring-[#1a4734]' }}">
                                    {{ $unpaidBadge > 99 ? '99+' : $unpaidBadge }}
                                </span>
                            @endif
                        </span>
                        <span class="text-xs leading-none {{ $isHist ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">History</span>
                    </a>

                @elseif(Auth::user()->isAdmin())
                    <!-- ADMIN MENU 1: Pendapatan Toko -->
                    @php $isRev = request()->routeIs('admin.revenue'); @endphp
                    <a href="{{ route('admin.revenue') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isRev ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isRev ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Pendapatan</span>
                    </a>

                    <!-- ADMIN MENU 2: Catatan Keuangan -->
                    @php $isLedger = request()->routeIs('admin.ledger'); @endphp
                    <a href="{{ route('admin.ledger') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isLedger ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isLedger ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Keuangan</span>
                    </a>

                    <!-- ADMIN MENU 3: Admin & Manajemen -->
                    @php $isMgmt = request()->routeIs('admin.management'); @endphp
                    <a href="{{ route('admin.management') }}" class="group flex flex-col items-center justify-center gap-1 py-1.5">
                        <span class="px-4 py-1 rounded-full flex items-center justify-center transition-colors {{ $isMgmt ? 'bg-[#f9dd9c] text-[#1a4734]' : 'text-white/75 group-hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </span>
                        <span class="text-xs leading-none {{ $isMgmt ? 'text-[#f9dd9c] font-bold' : 'text-white/75 font-medium group-hover:text-white' }}">Admin</span>
                    </a>
                @endif
            </div>
        </nav>
        @endauth

        <!-- Profile & Account Modal -->
        @auth
        <div
            x-cloak
            x-show="showProfileModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 px-4 py-6"
            @click.self="showProfileModal = false"
        >
            <div class="bg-white border border-neutral-200 w-full max-w-[440px] rounded-xl overflow-hidden text-[#171717] max-h-[90dvh] flex flex-col">
                <div class="bg-[#1a4734] text-white px-5 py-4 flex items-center justify-between flex-shrink-0">
                    <h3 class="font-bold text-[17px] tracking-tight flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#f9dd9c]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Pengaturan Akun</span>
                    </h3>
                    <button type="button" @click="showProfileModal = false" class="w-9 h-9 rounded-lg text-white/80 hover:text-white hover:bg-white/10 flex items-center justify-center" aria-label="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4">
                    <!-- Ringkasan Akun -->
                    <div class="bg-[#f9dd9c]/35 p-3.5 rounded-xl border border-[#1a4734]/15 text-[14px] space-y-2">
                        <div class="flex justify-between items-center gap-2 pb-1.5 border-b border-[#1a4734]/10">
                            <span class="font-medium text-neutral-600">Nama</span>
                            <span class="font-semibold text-[#171717] break-words text-right">{{ Auth::user()->name }}</span>
                        </div>
                        <div class="flex justify-between items-center gap-2 pb-1.5 border-b border-[#1a4734]/10">
                            <span class="font-medium text-neutral-600">Email</span>
                            <span class="font-semibold text-[#171717] break-words text-right">{{ Auth::user()->email }}</span>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <span class="font-medium text-neutral-600">Role Akun</span>
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold uppercase bg-[#418b24] text-white">{{ Auth::user()->role }}</span>
                        </div>
                    </div>

                    <!-- Formulir Ubah Profil -->
                    <form action="{{ route('profile.update') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Nama Lengkap</label>
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name', Auth::user()->name) }}"
                                required
                                class="w-full bg-[#F7F7F5] border border-neutral-300 px-3.5 py-2.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Alamat Email</label>
                            <input
                                type="email"
                                name="email"
                                value="{{ old('email', Auth::user()->email) }}"
                                required
                                class="w-full bg-[#F7F7F5] border border-neutral-300 px-3.5 py-2.5 rounded-lg font-medium text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"
                            >
                        </div>
                        <div>
                            <label class="block font-semibold text-[14px] text-[#171717] mb-1.5">Nomor Telepon (WhatsApp)</label>
                            <input
                                type="text"
                                name="phone"
                                value="{{ old('phone', Auth::user()->phone) }}"
                                placeholder="0812xxxxxxxx"
                                class="w-full bg-[#F7F7F5] border border-neutral-300 px-3.5 py-2.5 rounded-lg font-medium text-[15px] text-[#171717] tabular-nums focus:bg-white focus:border-[#1a4734] focus:outline-none"
                            >
                        </div>

                        <div class="pt-3 border-t border-neutral-200">
                            <p class="font-bold text-[15px] text-[#870903] mb-2.5">Ganti Kata Sandi (Opsional)</p>
                            <div class="space-y-3">
                                <div>
                                    <label class="block font-medium text-[13px] text-neutral-600 mb-1">Password Saat Ini</label>
                                    <input
                                        type="password"
                                        name="current_password"
                                        placeholder="Kosongkan jika tidak diganti"
                                        class="w-full bg-[#F7F7F5] border border-neutral-300 px-3.5 py-2.5 rounded-lg text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label class="block font-medium text-[13px] text-neutral-600 mb-1">Password Baru (min. 6 karakter)</label>
                                    <input
                                        type="password"
                                        name="password"
                                        placeholder="Kata sandi baru"
                                        class="w-full bg-[#F7F7F5] border border-neutral-300 px-3.5 py-2.5 rounded-lg text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label class="block font-medium text-[13px] text-neutral-600 mb-1">Ulangi Password Baru</label>
                                    <input
                                        type="password"
                                        name="password_confirmation"
                                        placeholder="Konfirmasi kata sandi"
                                        class="w-full bg-[#F7F7F5] border border-neutral-300 px-3.5 py-2.5 rounded-lg text-[15px] text-[#171717] focus:bg-white focus:border-[#1a4734] focus:outline-none"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 flex gap-2.5">
                            <button type="submit" class="flex-1 bg-[#418b24] text-white min-h-[44px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all">
                                Simpan Perubahan
                            </button>
                            <button type="button" @click="showProfileModal = false" class="bg-neutral-100 border border-neutral-300 text-[#171717] px-4 min-h-[44px] py-2.5 rounded-lg font-semibold text-[14px] hover:bg-neutral-200">
                                Batal
                            </button>
                        </div>
                    </form>

                    <div class="pt-3 border-t border-neutral-200">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-[#870903] text-white min-h-[44px] py-2.5 px-4 rounded-lg font-semibold text-[15px] hover:opacity-95 active:scale-[0.99] transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                <span>Keluar (Logout)</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endauth

    </div>

</body>
</html>
