@extends('layouts.app')

@section('title', 'Menu Harian & Pemesanan Sarapan - Rumah Sarapan Pak Nardi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-16 space-y-10">

    <!-- Hero Banner & Promotion -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#8A0606] via-[#7A0404] to-[#5B0303] text-white p-8 md:p-12 shadow-xl shadow-red-950/20">
        <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-8 lg:gap-12">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/15 backdrop-blur-xs text-amber-200 mb-4 border border-white/20">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-300"></i> Masakan Segar Berganti Setiap Hari
                </span>
                <h1 class="text-3xl md:text-5xl font-extrabold tracking-tight leading-tight mb-4">
                    Sarapan Enak, Hangat &amp; Tanpa Ribet
                </h1>
                <p class="text-red-100/90 text-sm md:text-base leading-relaxed mb-6 max-w-xl">
                    Pilih menu sarapan &amp; hidangan harian favoritmu dari Senin hingga Jumat. Dimasak langsung setiap pagi dengan bahan pilihan berkualitas, bersih, dan higienis.
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="#menu-harian" class="px-6 py-3 bg-white text-[#810505] font-bold rounded-2xl shadow-md hover:bg-amber-50 transition-colors text-sm flex items-center gap-2">
                        <i data-lucide="utensils" class="w-4 h-4"></i>
                        <span>Pilih Menu Sekarang</span>
                    </a>
                    <a href="{{ route('special-order.form') }}" class="px-6 py-3 bg-[#5B0303]/80 hover:bg-[#490202] text-white font-bold rounded-2xl border border-white/20 transition-colors text-sm flex items-center gap-2">
                        <i data-lucide="party-popper" class="w-4 h-4 text-amber-300"></i>
                        <span>Butuh Pesanan Khusus / Acara?</span>
                    </a>
                </div>
            </div>

            <!-- Mascot Illustration -->
            <div class="shrink-0 relative">
                <img src="{{ asset('images/mascot.png') }}"
                     alt="Maskot Rumah Sarapan Pak Nardi"
                     class="w-56 sm:w-64 lg:w-72 h-auto object-contain drop-shadow-[0_14px_24px_rgba(0,0,0,0.35)] transition-transform duration-300 hover:scale-105">
            </div>
        </div>

        <!-- Decorative background elements -->
        <div class="absolute -right-12 -bottom-12 w-96 h-96 bg-amber-400/10 rounded-full blur-2xl pointer-events-none"></div>
    </div>

    <!-- Day Navigation Bar (Senin - Jumat) -->
    <div id="menu-harian" class="space-y-4 pt-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold text-[#810505] uppercase tracking-widest block mb-1">Jadwal Makanan</span>
                <h2 class="text-2xl md:text-3xl font-extrabold text-stone-900 tracking-tight">Pilih Jadwal Menu Harian</h2>
            </div>
            <p class="text-xs text-stone-500">
                Hari ini: <strong class="text-stone-800">{{ \App\Models\DailyMenu::getDayNameInIndonesian($todayEnglish) }}</strong>
            </p>
        </div>

        @php
            $daysOfWeek = [
                'monday' => 'Senin',
                'tuesday' => 'Selasa',
                'wednesday' => 'Rabu',
                'thursday' => 'Kamis',
                'friday' => 'Jumat',
            ];
        @endphp

        <!-- Day Selector Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
            @foreach ($daysOfWeek as $key => $name)
                @php
                    $isToday = ($key === $todayEnglish);
                    $isSelected = ($key === $selectedDay);
                @endphp
                <a href="{{ route('home', ['day' => $key]) }}#menu-harian"
                   class="shrink-0 px-5 py-3 rounded-2xl font-bold text-sm transition-all flex items-center gap-2 border {{ $isSelected ? 'bg-[#810505] text-white border-[#6A0404] shadow-md shadow-red-900/20' : 'bg-white text-stone-700 hover:bg-stone-100 border-stone-200' }}">
                    <i data-lucide="calendar" class="w-4 h-4 {{ $isSelected ? 'text-amber-300' : 'text-stone-400' }}"></i>
                    <span>{{ $name }}</span>
                    @if ($isToday)
                        <span class="text-[10px] px-1.5 py-0.5 rounded-md font-bold uppercase tracking-wider {{ $isSelected ? 'bg-amber-400 text-[#5B0303]' : 'bg-red-100 text-[#810505]' }}">Hari Ini</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <!-- Daily Menu Cards Grid -->
    <div>
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-bold text-stone-800 flex items-center gap-2">
                <span>Daftar Menu Hari {{ $daysOfWeek[$selectedDay] ?? 'Hari Ini' }}</span>
                <span class="text-xs font-semibold px-2.5 py-1 bg-stone-200 text-stone-700 rounded-full">{{ $dailyMenus->count() }} Pilihan</span>
            </h3>
        </div>

        @if ($dailyMenus->isEmpty())
            <div class="text-center py-16 bg-white rounded-3xl border border-stone-200 p-8 shadow-xs">
                <div class="w-16 h-16 mx-auto mb-4 bg-red-50 text-[#810505] rounded-full flex items-center justify-center">
                    <i data-lucide="utensils-crossed" class="w-8 h-8"></i>
                </div>
                <h4 class="text-base font-bold text-stone-800 mb-1">Belum Ada Menu untuk Hari Ini</h4>
                <p class="text-sm text-stone-500 max-w-md mx-auto mb-6">
                    Admin belum memasukkan menu terjadwal untuk hari {{ $daysOfWeek[$selectedDay] ?? $selectedDay }}. Silakan cek hari lainnya atau hubungi kami untuk pesanan khusus.
                </p>
                <a href="{{ route('special-order.form') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#810505] text-white rounded-xl text-xs font-bold hover:bg-[#6A0404] transition-colors">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    <span>Ajukan Pesanan Khusus</span>
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($dailyMenus as $menu)
                    @php
                        $food = $menu->foodItem;
                        $remaining = $menu->remaining_quota;
                    @endphp
                    <div class="bg-white rounded-3xl border border-stone-200 overflow-hidden shadow-xs hover:shadow-lg transition-all flex flex-col group">
                        <!-- Image Container with Badges -->
                        <div class="relative h-48 bg-stone-100 overflow-hidden">
                            <img src="{{ $food->image_url ?? 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=600' }}" 
                                 alt="{{ $food->name }}" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            
                            <!-- Badges -->
                            <div class="absolute top-3 left-3 flex flex-col gap-1.5 items-start">
                                @if ($menu->badge_label)
                                    <span class="px-2.5 py-1 bg-[#810505] text-white text-[11px] font-bold rounded-lg shadow-sm">
                                        {{ $menu->badge_label }}
                                    </span>
                                @endif
                                @if ($food->is_signature)
                                    <span class="px-2.5 py-1 bg-stone-900 text-white text-[11px] font-bold rounded-lg shadow-sm flex items-center gap-1">
                                        <i data-lucide="award" class="w-3 h-3 text-amber-400"></i> Signature
                                    </span>
                                @endif
                            </div>

                            @if ($food->is_spicy)
                                <div class="absolute top-3 right-3 px-2 py-1 bg-rose-600 text-white text-[11px] font-bold rounded-lg shadow-sm flex items-center gap-1">
                                    <i data-lucide="flame" class="w-3 h-3"></i> Pedas
                                </div>
                            @endif

                            <div class="absolute bottom-3 right-3 px-2.5 py-1 bg-stone-900/80 backdrop-blur text-white text-[11px] font-semibold rounded-lg">
                                {{ $food->portion_info }}
                            </div>
                        </div>

                        <!-- Card Content -->
                        <div class="p-6 flex-1 flex flex-col">
                            <div class="text-[11px] font-semibold text-[#810505] uppercase tracking-wider mb-1">
                                {{ $food->category->name ?? 'Menu Makanan' }}
                            </div>
                            <h4 class="text-base font-bold text-stone-900 group-hover:text-[#810505] transition-colors mb-2">
                                {{ $food->name }}
                            </h4>
                            <p class="text-xs text-stone-600 line-clamp-2 leading-relaxed mb-4 flex-1">
                                {{ $food->description }}
                            </p>

                            <!-- Quota Indicator -->
                            <div class="mb-4 bg-stone-50 p-2.5 rounded-xl border border-stone-200">
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="text-stone-500 font-medium">Sisa Porsi Hari Ini:</span>
                                    <span class="font-bold {{ $remaining <= 5 ? 'text-rose-600' : 'text-emerald-700' }}">
                                        {{ $remaining }} / {{ $menu->quota }} Porsi
                                    </span>
                                </div>
                                @php
                                    $percent = $menu->quota > 0 ? min(100, round(($menu->ordered_count / $menu->quota) * 100)) : 0;
                                @endphp
                                <div class="w-full h-1.5 bg-stone-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-[#810505] rounded-full" style="width: {{ $percent }}%"></div>
                                </div>
                            </div>

                            <!-- Price & Add Button -->
                            <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                                <div>
                                    <span class="text-[11px] text-stone-400 block font-medium">Harga</span>
                                    <span class="text-base font-extrabold text-stone-900">
                                        Rp {{ number_format($food->price, 0, ',', '.') }}
                                    </span>
                                </div>

                                @if ($remaining > 0)
                                    <button type="button" 
                                            onclick="addToCart({{ $food->id }}, '{{ addslashes($food->name) }}', {{ (float) $food->price }})"
                                            class="px-4 py-2.5 bg-[#810505] hover:bg-[#6A0404] active:scale-95 text-white text-xs font-bold rounded-xl shadow-md shadow-red-900/20 transition-all flex items-center gap-1.5 cursor-pointer">
                                        <i data-lucide="plus" class="w-4 h-4"></i>
                                        <span>Pesan</span>
                                    </button>
                                @else
                                    <span class="px-3 py-2 bg-stone-200 text-stone-500 text-xs font-bold rounded-xl cursor-not-allowed">
                                        Habis
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Special Order Highlight Section (Banner Khusus di Halaman Utama) -->
    <div class="rounded-3xl bg-red-50/70 border-2 border-dashed border-red-200 p-8 md:p-10 flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="space-y-2 max-w-xl">
            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#810505] bg-red-100 px-3 py-1 rounded-full uppercase tracking-wider">
                <i data-lucide="star" class="w-3.5 h-3.5"></i> Bagian Tersendiri
            </span>
            <h3 class="text-2xl font-extrabold text-stone-900">Punya Acara Tertentu atau Pesanan Porsi Khusus?</h3>
            <p class="text-sm text-stone-600 leading-relaxed">
                Kami melayani pesanan khusus seperti katering kantor, tumpengan, hajatan, acara keluarga besar, hingga menu custom. Ajukan permintaan khusus dan tim kami akan segera menghubungi Anda dengan penawaran harga terbaik.
            </p>
        </div>
        <a href="{{ route('special-order.form') }}" class="shrink-0 px-6 py-3.5 bg-[#810505] hover:bg-[#6A0404] text-white font-bold text-sm rounded-2xl shadow-lg shadow-red-900/20 transition-all flex items-center gap-2">
            <i data-lucide="send" class="w-4 h-4"></i>
            <span>Buka Formulir Pesanan Khusus</span>
        </a>
    </div>

</div>
@endsection

