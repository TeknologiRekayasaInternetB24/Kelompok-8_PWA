@extends('layouts.app')

@section('title', 'Daftar Akun Baru - Rumah Sarapan Pak Nardi')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl border border-stone-200 shadow-xl shadow-stone-200/50 p-6 sm:p-8 space-y-6">
        
        <!-- Header -->
        <div class="text-center space-y-2">
            <div class="w-16 h-16 rounded-2xl bg-[#810505] p-1.5 flex items-center justify-center mx-auto shadow-md shadow-red-900/20">
                <img src="{{ asset('images/mascot.png') }}" alt="Logo Rumah Sarapan Pak Nardi" class="w-full h-full object-contain">
            </div>
            <h2 class="text-2xl font-extrabold text-stone-900 tracking-tight">Daftar Akun Baru</h2>
            <p class="text-xs text-stone-500">Buat akun untuk memesan makanan dan memantau riwayat pesanan Anda</p>
        </div>

        <!-- Form -->
        <form action="{{ route('register') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <div>
                <label class="block font-semibold text-stone-700 mb-1.5">Nama Lengkap *</label>
                <div class="relative">
                    <i data-lucide="user" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Siti Aisyah"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-stone-700 mb-1.5">Alamat Email *</label>
                <div class="relative">
                    <i data-lucide="mail" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-stone-700 mb-1.5">Nomor WhatsApp / HP *</label>
                <div class="relative">
                    <i data-lucide="phone" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="Contoh: 081234567890"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-stone-700 mb-1.5">Alamat Pengantaran Default *</label>
                <textarea name="address" rows="2" required placeholder="Jl. Merpati No. 15, RT 02/RW 04, Jakarta..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">{{ old('address') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-stone-700 mb-1.5">Password *</label>
                    <input type="password" name="password" required placeholder="Min. 8 karakter, huruf & angka"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
                <div>
                    <label class="block font-semibold text-stone-700 mb-1.5">Ulangi Password *</label>
                    <input type="password" name="password_confirmation" required placeholder="Konfirmasi password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
            </div>

            <button type="submit" class="w-full py-3 bg-[#810505] hover:bg-[#6A0404] active:scale-95 text-white font-bold rounded-xl shadow-md shadow-red-900/20 transition-all cursor-pointer flex items-center justify-center gap-2 text-sm mt-3">
                <span>Daftar Sekarang</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </form>

        <!-- Footer Link -->
        <div class="text-center text-xs text-stone-500 pt-2 border-t border-stone-100">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-bold text-[#810505] hover:text-[#6A0404] ml-1">
                Masuk di Sini
            </a>
        </div>
    </div>
</div>
@endsection
