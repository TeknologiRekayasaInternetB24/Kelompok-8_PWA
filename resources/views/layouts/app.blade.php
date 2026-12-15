<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Rumah Sarapan Pak Nardi - Pemesanan Sarapan & Menu Harian')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mascot.png') }}">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body class="bg-stone-50 text-stone-800 min-h-screen flex flex-col antialiased">

    <!-- Top Notification / Info Bar -->
    <div class="bg-[#810505] text-white text-[11px] sm:text-xs py-2 px-3 sm:px-4 text-center font-medium shadow-inner flex items-center justify-center gap-2">
        <span class="inline-block px-2 py-0.5 bg-[#5B0303] text-amber-300 rounded-full text-[10px] sm:text-[11px] font-bold tracking-wide uppercase shrink-0">Info</span>
        <span class="leading-snug">Pemesanan menu sarapan &amp; hidangan harian buka Senin - Jumat (08:00 - 15:00)! Melayani juga pesanan khusus porsi besar &amp; katering acara.</span>
    </div>

    <!-- Main Navigation Header -->
    <header class="bg-white/95 backdrop-blur sticky top-0 z-40 border-b border-stone-200 shadow-xs">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-2">
            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3 group min-w-0 shrink">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-[#810505] p-1 flex items-center justify-center shadow-md shadow-red-900/20 group-hover:scale-105 transition-transform shrink-0">
                    <img src="{{ asset('images/mascot.png') }}" alt="Logo Rumah Sarapan Pak Nardi" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="text-sm sm:text-lg lg:text-xl font-extrabold tracking-tight text-stone-900 block leading-tight truncate">
                        <span class="hidden sm:inline">Rumah Sarapan </span><span class="text-[#810505]">Pak Nardi</span>
                    </span>
                    <span class="text-[10px] sm:text-[11px] font-medium text-stone-500 hidden sm:block uppercase tracking-wider truncate">Sarapan &amp; Menu Harian</span>
                </div>
            </a>

            <!-- Nav Links (Desktop) -->
            <nav class="hidden md:flex items-center gap-1 font-medium text-sm text-stone-600 shrink-0">
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-xl transition-colors {{ request()->routeIs('home') ? 'bg-red-50 text-[#810505] font-semibold' : 'hover:bg-stone-100 hover:text-stone-900' }}">
                    Menu Harian
                </a>
                
                <!-- Special Order Navigation (Highlighted) -->
                <a href="{{ route('special-order.form') }}" class="px-4 py-2 rounded-xl flex items-center gap-2 transition-all {{ request()->routeIs('special-order.form') ? 'bg-[#810505] text-white shadow-sm shadow-red-900/30 font-semibold' : 'bg-red-50 text-[#810505] hover:bg-red-100 border border-red-200' }}">
                    <i data-lucide="sparkles" class="w-4 h-4 {{ request()->routeIs('special-order.form') ? 'text-amber-300' : 'text-[#810505]' }}"></i>
                    <span>Pesanan Khusus</span>
                    <span class="text-[10px] bg-amber-400 text-[#5B0303] px-1.5 py-0.5 rounded-full font-bold uppercase tracking-wider ml-1">Event</span>
                </a>

                <a href="{{ route('tracking') }}" class="px-4 py-2 rounded-xl transition-colors {{ request()->routeIs('tracking') ? 'bg-red-50 text-[#810505] font-semibold' : 'hover:bg-stone-100 hover:text-stone-900' }}">
                    Lacak Pesanan
                </a>
            </nav>

            <!-- Right Actions (Auth & Cart) -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                @auth
                    <!-- User is Logged In -->
                    <a href="{{ route('my-orders') }}" class="inline-flex items-center gap-1.5 text-xs font-bold p-2 sm:px-3 sm:py-2 rounded-xl {{ request()->routeIs('my-orders') ? 'bg-red-100 text-[#810505] border border-red-300' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }} transition-colors" title="Riwayat Pesanan Saya">
                        <i data-lucide="receipt" class="w-4 h-4 text-[#810505]"></i>
                        <span class="hidden sm:inline">Pesanan Saya</span>
                    </a>

                    <a href="{{ route('two-factor.settings') }}" class="inline-flex items-center gap-1.5 text-xs font-bold p-2 sm:px-3 sm:py-2 rounded-xl {{ request()->routeIs('two-factor.*') ? 'bg-red-100 text-[#810505] border border-red-300' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }} transition-colors" title="Pengaturan Keamanan">
                        <i data-lucide="shield-check" class="w-4 h-4 text-[#810505]"></i>
                        <span class="hidden sm:inline">Keamanan</span>
                    </a>

                    @if (auth()->user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="inline-flex items-center gap-1.5 text-xs font-bold p-2 sm:px-3 sm:py-2 rounded-xl bg-stone-900 text-amber-400 hover:bg-black transition-colors" title="Buka Filament Admin Panel">
                            <i data-lucide="shield" class="w-4 h-4 text-amber-400"></i>
                            <span class="hidden sm:inline">Admin Panel</span>
                        </a>
                    @endif

                    <!-- User Name & Logout Form -->
                    <div class="flex items-center gap-1.5 pl-1 border-l border-stone-200">
                        <span class="text-xs font-extrabold text-stone-800 hidden lg:inline max-w-28 truncate">{{ auth()->user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="p-2 text-stone-400 hover:text-rose-600 rounded-xl hover:bg-stone-100 transition-colors cursor-pointer" title="Keluar / Logout">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                @else
                    <!-- Guest Links -->
                    <a href="{{ route('login') }}" class="text-xs font-bold text-stone-700 hover:text-[#810505] px-2.5 sm:px-3 py-2 rounded-xl hover:bg-stone-100 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="text-xs font-bold px-2.5 sm:px-3 py-2 rounded-xl bg-stone-900 text-white hover:bg-black transition-colors shadow-xs">
                        Daftar
                    </a>
                @endauth

                <!-- Cart Button -->
                <button type="button" onclick="openCartDrawer()" class="relative inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-4 py-2 rounded-xl bg-[#810505] hover:bg-[#6A0404] text-white text-xs sm:text-sm font-semibold shadow-md shadow-red-900/20 transition-all cursor-pointer">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span id="cart-badge" class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 text-xs font-bold bg-amber-400 text-[#5B0303] rounded-full">0</span>
                </button>
            </div>
        </div>

        <!-- Mobile Quick Navigation Bar -->
        <nav class="md:hidden border-t border-stone-100 bg-stone-50/90 px-3 py-2 flex items-center justify-between gap-1.5 text-xs font-semibold overflow-x-auto">
            <a href="{{ route('home') }}" class="flex-1 text-center px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors {{ request()->routeIs('home') ? 'bg-[#810505] text-white shadow-xs' : 'bg-white text-stone-700 border border-stone-200' }}">
                Menu Harian
            </a>
            <a href="{{ route('special-order.form') }}" class="flex-1 text-center px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors {{ request()->routeIs('special-order.form') ? 'bg-[#810505] text-white shadow-xs' : 'bg-red-50 text-[#810505] border border-red-200' }}">
                Pesanan Khusus
            </a>
            <a href="{{ route('tracking') }}" class="flex-1 text-center px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors {{ request()->routeIs('tracking') ? 'bg-[#810505] text-white shadow-xs' : 'bg-white text-stone-700 border border-stone-200' }}">
                Lacak Pesanan
            </a>
        </nav>
    </header>

    <!-- Session Alerts -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if (session('success'))
            <div class="p-4 mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3 shadow-xs">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('warning'))
            <div class="p-4 mb-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                {{ session('warning') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 mb-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start gap-3 shadow-xs">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
                <div class="text-sm">
                    <p class="font-bold mb-1">Periksa kembali data Anda:</p>
                    <ul class="list-disc pl-5 space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>

    <!-- Main Page Content -->
    <main class="flex-1 pb-16">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-[#2B0505] text-stone-300 py-12 border-t border-red-950 mt-auto text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="md:col-span-2">
                <div class="flex items-center gap-3 mb-4">
                    <img src="{{ asset('images/mascot.png') }}" alt="Logo Rumah Sarapan Pak Nardi" class="w-12 h-12 object-contain">
                    <span class="text-xl font-bold text-white">Rumah Sarapan <span class="text-amber-400">Pak Nardi</span></span>
                </div>
                <p class="text-stone-300/80 text-sm max-w-md leading-relaxed">
                    Layanan pemesanan sarapan &amp; makanan harian terpercaya dengan variasi menu berganti setiap harinya. Melayani pesanan menu harian box serta pesanan khusus untuk kebutuhan rapat kantor, tumpengan, hajatan, hingga paket katering acara.
                </p>
            </div>
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wider">Akses Cepat</h4>
                <ul class="space-y-2 text-stone-300/80">
                    <li><a href="{{ route('home') }}" class="hover:text-amber-400 transition-colors">Menu Harian</a></li>
                    <li><a href="{{ route('special-order.form') }}" class="hover:text-amber-400 transition-colors">Pesanan Khusus / Katering</a></li>
                    <li><a href="{{ route('tracking') }}" class="hover:text-amber-400 transition-colors">Lacak Status Pesanan</a></li>
                    <li><a href="{{ url('/admin') }}" class="hover:text-amber-400 transition-colors">Panel Admin (Filament)</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wider">Kontak &amp; Lokasi</h4>
                <p class="text-stone-300/80 text-sm leading-relaxed mb-3">
                    Sidoarjo, Jl. Raya Juanda No. 26, Sidoarjo<br>
                    WhatsApp: <a href="https://wa.me/6281332287003" target="_blank" rel="noopener" class="text-amber-400 hover:underline font-semibold">0813-3228-7003</a>
                </p>
                <span class="inline-block px-3 py-1 bg-emerald-950 text-emerald-400 border border-emerald-800 text-xs rounded-full font-medium">Buka Senin - Jumat 08:00 - 15:00</span>
            </div>
        </div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 mt-8 border-t border-red-950 text-center text-xs text-stone-400">
            &copy; {{ date('Y') }} Rumah Sarapan Pak Nardi. Layanan Sarapan &amp; Menu Harian.
        </div>
    </footer>

    <!-- Cart Modal / Sliding Drawer -->
    <div id="cart-drawer" class="fixed inset-0 z-50 overflow-hidden hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-stone-900/50 backdrop-blur-xs transition-opacity" onclick="closeCartDrawer()"></div>
        <div class="fixed inset-y-0 right-0 pl-0 sm:pl-10 max-w-full flex">
            <div class="w-screen max-w-md bg-white shadow-2xl flex flex-col h-full max-h-dvh">
                <!-- Fixed Drawer Header -->
                <div class="px-5 py-4 bg-stone-50 border-b border-stone-200 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2">
                        <i data-lucide="shopping-bag" class="w-5 h-5 text-[#810505]"></i>
                        <h3 class="text-base sm:text-lg font-bold text-stone-900">Keranjang Pesanan</h3>
                    </div>
                    <button type="button" onclick="closeCartDrawer()" class="p-2 text-stone-500 hover:text-stone-700 rounded-xl hover:bg-stone-200 cursor-pointer" aria-label="Tutup Keranjang">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Unified Scrollable Body (Items + Checkout Form) -->
                <div class="flex-1 overflow-y-auto overscroll-contain">
                    <!-- Cart Items List -->
                    <div id="cart-items-container" class="p-4 sm:p-5 space-y-3">
                        <p id="empty-cart-msg" class="text-center text-stone-500 text-sm py-12">Keranjang Anda masih kosong. Silakan pilih menu harian yang tersedia!</p>
                    </div>

                    <!-- Checkout Form -->
                    <form id="checkout-form" action="{{ route('order.store') }}" method="POST" class="p-4 sm:p-5 pb-10 bg-stone-50 border-t border-stone-200 space-y-4 hidden">
                        @csrf
                        <!-- Dynamic Hidden Inputs for Cart Items will be inserted here -->
                        <div id="cart-hidden-inputs"></div>

                        <!-- Delivery Summary -->
                        <div class="bg-white p-4 rounded-xl border border-stone-200 space-y-2 text-xs">
                            <div class="flex justify-between text-stone-600">
                                <span>Subtotal Makanan:</span>
                                <span id="cart-subtotal" class="font-semibold text-stone-900">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-stone-600">
                                <span>Ongkos Kirim (Flat):</span>
                                <span class="font-semibold text-stone-900">Rp 10.000</span>
                            </div>
                            <div class="border-t border-stone-100 pt-2 flex justify-between text-sm font-bold text-stone-900">
                                <span>Total Pembayaran:</span>
                                <span id="cart-total" class="text-[#810505] font-extrabold">Rp 0</span>
                            </div>
                        </div>

                        <div class="space-y-3 text-xs">
                            @auth
                                <input type="hidden" name="customer_email" value="{{ auth()->user()->email }}">
                                <div class="p-2.5 bg-red-50 border border-red-200 rounded-lg text-[#810505] text-[11px] flex items-center justify-between">
                                    <span>Pesan sebagai: <strong>{{ auth()->user()->name }}</strong></span>
                                    <span class="text-[#810505] font-semibold">Tersimpan</span>
                                </div>
                            @else
                                <div class="p-2.5 bg-stone-100 rounded-lg text-stone-600 text-[11px] flex items-center justify-between">
                                    <span>Sudah punya akun?</span>
                                    <a href="{{ route('login') }}" class="font-bold text-[#810505] hover:underline">Masuk</a>
                                </div>
                            @endauth
                            <div>
                                <label class="block font-semibold text-stone-700 mb-1">Nama Lengkap *</label>
                                <input type="text" name="customer_name" value="{{ auth()->check() ? auth()->user()->name : '' }}" required placeholder="Contoh: Budi Santoso" class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-stone-700 mb-1">Nomor WhatsApp / HP *</label>
                                <input type="tel" name="customer_phone" value="{{ auth()->check() ? auth()->user()->phone : '' }}" required placeholder="Contoh: 081332287003" class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-stone-700 mb-1">Alamat Pengantaran Lengkap *</label>
                                <textarea name="delivery_address" rows="2" required placeholder="Jl. Raya Juanda No. 26, Sidoarjo..." class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">{{ auth()->check() ? auth()->user()->address : '' }}</textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-stone-700 mb-1">Tanggal Antar *</label>
                                    <input type="date" name="delivery_date" value="{{ old('delivery_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-stone-700 mb-1">Slot Jam *</label>
                                    <select name="delivery_time_slot" class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">
                                        @foreach (\App\Models\Order::DELIVERY_TIME_SLOTS as $slot)
                                            <option value="{{ $slot }}" @selected(old('delivery_time_slot', 'Siang (11:30 - 13:00)') === $slot)>{{ $slot }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-stone-700 mb-1">Metode Pembayaran *</label>
                                <select name="payment_method" class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">
                                    <option value="cod">Bayar di Tempat (COD)</option>
                                    <option value="qris">QRIS (Scan Barcode)</option>
                                    <option value="transfer_bank">Transfer Bank (BCA / Mandiri)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-stone-700 mb-1">Catatan Tambahan (Opsional)</label>
                                <input type="text" name="customer_notes" placeholder="Misal: Sambal dipisah, tanpa sendok..." class="w-full px-3 py-2.5 rounded-lg border border-stone-300 bg-white focus:ring-2 focus:ring-[#810505] focus:outline-none">
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3.5 bg-[#810505] hover:bg-[#6A0404] text-white font-bold rounded-xl shadow-md shadow-red-900/30 transition-all cursor-pointer flex items-center justify-center gap-2 text-sm">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Konfirmasi &amp; Buat Pesanan</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        lucide.createIcons();

        // Simple Cart Logic using localStorage
        let cart = [];
        try {
            const savedCart = JSON.parse(localStorage.getItem('dapur_rasa_cart'));
            if (Array.isArray(savedCart)) {
                cart = savedCart.map(item => ({
                    id: Number(item.id),
                    name: String(item.name),
                    price: Number(item.price) || 0,
                    quantity: Number(item.quantity) || 1,
                })).filter(item => item.id > 0 && item.quantity > 0);
            }
        } catch (e) {
            cart = [];
            localStorage.removeItem('dapur_rasa_cart');
        }

        function updateCartUI() {
            const badge = document.getElementById('cart-badge');
            const container = document.getElementById('cart-items-container');
            const checkoutForm = document.getElementById('checkout-form');
            const hiddenInputs = document.getElementById('cart-hidden-inputs');
            const subtotalEl = document.getElementById('cart-subtotal');
            const totalEl = document.getElementById('cart-total');

            const totalCount = cart.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
            if (badge) {
                badge.innerText = totalCount;
            }

            if (cart.length === 0) {
                if (checkoutForm) {
                    checkoutForm.classList.add('hidden');
                }
                if (hiddenInputs) {
                    hiddenInputs.innerHTML = '';
                }
                if (container) {
                    container.innerHTML = '<p id="empty-cart-msg" class="text-center text-stone-500 text-sm py-12">Keranjang Anda masih kosong. Silakan pilih menu harian yang tersedia!</p>';
                }
                localStorage.setItem('dapur_rasa_cart', JSON.stringify(cart));
                return;
            }

            if (checkoutForm) {
                checkoutForm.classList.remove('hidden');
            }

            let subtotal = 0;
            let html = '';
            let inputsHtml = '';

            cart.forEach((item, index) => {
                const price = Number(item.price) || 0;
                const qty = Number(item.quantity) || 1;
                const itemTotal = price * qty;
                subtotal += itemTotal;

                html += `
                    <div class="flex items-center justify-between p-3 bg-stone-50 rounded-xl border border-stone-200">
                        <div class="flex-1 pr-2">
                            <h4 class="text-xs font-bold text-stone-900">${item.name}</h4>
                            <div class="text-[11px] text-[#810505] font-medium">Rp ${price.toLocaleString('id-ID')} / porsi</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="changeQty(${index}, -1)" class="w-6 h-6 rounded bg-white border border-stone-300 text-stone-700 flex items-center justify-center font-bold text-xs hover:bg-stone-100 cursor-pointer">-</button>
                            <span class="text-xs font-bold text-stone-800 w-5 text-center">${qty}</span>
                            <button type="button" onclick="changeQty(${index}, 1)" class="w-6 h-6 rounded bg-white border border-stone-300 text-stone-700 flex items-center justify-center font-bold text-xs hover:bg-stone-100 cursor-pointer">+</button>
                        </div>
                    </div>
                `;

                inputsHtml += `
                    <input type="hidden" name="items[${index}][food_item_id]" value="${item.id}">
                    <input type="hidden" name="items[${index}][quantity]" value="${qty}">
                `;
            });

            if (container) {
                container.innerHTML = html;
            }
            if (hiddenInputs) {
                hiddenInputs.innerHTML = inputsHtml;
            }
            if (subtotalEl) {
                subtotalEl.innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
            }
            if (totalEl) {
                totalEl.innerText = 'Rp ' + (subtotal + 10000).toLocaleString('id-ID');
            }

            localStorage.setItem('dapur_rasa_cart', JSON.stringify(cart));
            lucide.createIcons();
        }

        function addToCart(id, name, price) {
            const itemId = Number(id);
            const itemPrice = Number(price) || 0;
            const existing = cart.find(i => Number(i.id) === itemId);

            if (existing) {
                existing.quantity = (Number(existing.quantity) || 0) + 1;
            } else {
                cart.push({ id: itemId, name: String(name), price: itemPrice, quantity: 1 });
            }

            updateCartUI();
            openCartDrawer();
        }

        function changeQty(index, change) {
            if (!cart[index]) return;
            cart[index].quantity = (Number(cart[index].quantity) || 0) + Number(change);
            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }
            updateCartUI();
        }

        function openCartDrawer() {
            const drawer = document.getElementById('cart-drawer');
            if (drawer) {
                drawer.classList.remove('hidden');
            }
        }

        function closeCartDrawer() {
            const drawer = document.getElementById('cart-drawer');
            if (drawer) {
                drawer.classList.add('hidden');
            }
        }

        document.addEventListener('DOMContentLoaded', updateCartUI);
        @if (session('success'))
            localStorage.removeItem('dapur_rasa_cart');
            cart = [];
        @endif

        document.addEventListener('DOMContentLoaded', function () {
            @if (session('success'))
                localStorage.removeItem('dapur_rasa_cart');
                cart = [];
            @endif
            updateCartUI();
        });
    </script>
    @yield('scripts')
</body>
</html>
