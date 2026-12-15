@extends('layouts.app')

@section('title', 'Masuk ke Akun Anda - Rumah Sarapan Pak Nardi')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl border border-stone-200 shadow-xl shadow-stone-200/50 p-6 sm:p-8 space-y-6">
        
        <!-- Header -->
        <div class="text-center space-y-2">
            <div class="w-16 h-16 rounded-2xl bg-[#810505] p-1.5 flex items-center justify-center mx-auto shadow-md shadow-red-900/20">
                <img src="{{ asset('images/mascot.png') }}" alt="Logo Rumah Sarapan Pak Nardi" class="w-full h-full object-contain">
            </div>
            <h2 class="text-2xl font-extrabold text-stone-900 tracking-tight">Masuk ke Akun</h2>
            <p class="text-xs text-stone-500">Silakan login untuk memantau pesanan dan mempermudah checkout</p>
        </div>

        <!-- Form -->
        <form action="{{ route('login') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <div>
                <label class="block font-semibold text-stone-700 mb-1.5">Alamat Email *</label>
                <div class="relative">
                    <i data-lucide="mail" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="email" name="email" id="login-email" value="{{ old('email') }}" required placeholder="nama@email.com"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-semibold text-stone-700">Password *</label>
                </div>
                <div class="relative">
                    <i data-lucide="lock" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="password" name="password" id="login-password" required placeholder="••••••••"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none text-stone-800">
                </div>
            </div>

            <div class="flex items-center justify-between text-xs pt-1">
                <label class="flex items-center gap-2 cursor-pointer text-stone-600">
                    <input type="checkbox" name="remember" class="rounded text-[#810505] focus:ring-[#810505] border-stone-300">
                    <span>Ingat saya di perangkat ini</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 bg-[#810505] hover:bg-[#6A0404] active:scale-95 text-white font-bold rounded-xl shadow-md shadow-red-900/20 transition-all cursor-pointer flex items-center justify-center gap-2 text-sm mt-2">
                <span>Masuk Sekarang</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </form>

        <!-- Quick Demo Account Helper 
        <div class="bg-stone-50 p-4 rounded-2xl border border-stone-200 text-xs space-y-2">
            <span class="font-bold text-stone-700 block text-[11px] uppercase tracking-wider">Akun Demo Pengujian:</span>
            <div class="grid grid-cols-2 gap-2 text-[11px]">
                <button type="button" onclick="fillLogin('admin@catering.test', 'password')" class="p-2 bg-white rounded-lg border border-stone-200 text-left hover:border-[#810505] transition-colors">
                    <strong class="block text-[#810505]">Admin Toko</strong>
                    <span class="text-stone-400">admin@catering.test</span>
                </button>
                <button type="button" onclick="fillLogin('budi@gmail.com', 'password')" class="p-2 bg-white rounded-lg border border-stone-200 text-left hover:border-[#810505] transition-colors">
                    <strong class="block text-amber-700">Pelanggan</strong>
                    <span class="text-stone-400">budi@gmail.com</span>
                </button>
            </div>
            <span class="text-[10px] text-stone-400 block text-center">Password untuk semua akun demo: <strong>password</strong></span>
        </div>-->

        <!-- Footer Link -->
        <div class="text-center text-xs text-stone-500 pt-2 border-t border-stone-100">
            Belum memiliki akun?
            <a href="{{ route('register') }}" class="font-bold text-[#810505] hover:text-[#6A0404] ml-1">
                Daftar Akun Baru
            </a>
        </div>
    </div>
</div>

<!--<script>
    function fillLogin(email, password) {
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = password;
    }
</script>-->
@endsection
