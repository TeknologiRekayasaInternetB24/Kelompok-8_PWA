@extends('layouts.app')

@section('title', 'Verifikasi Dua Faktor - Rumah Sarapan Pak Nardi')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl border border-stone-200 shadow-xl shadow-stone-200/50 p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-16 h-16 rounded-2xl bg-[#810505] text-white flex items-center justify-center mx-auto">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-stone-900">Verifikasi Dua Faktor</h1>
            <p class="text-sm text-stone-500">Masukkan kode dari aplikasi authenticator untuk melanjutkan login.</p>
        </div>

        <form action="{{ route('two-factor.verify') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Kode authenticator (6 digit)</label>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6"
                       class="w-full px-3.5 py-3 rounded-xl border border-stone-300 text-center text-2xl tracking-[0.5em] font-bold focus:ring-2 focus:ring-[#810505] focus:outline-none">
            </div>
            <div class="text-center text-xs text-stone-400">Atau gunakan satu recovery code jika perangkat authenticator tidak tersedia.</div>
            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1.5">Recovery code</label>
                <input type="text" name="recovery_code" autocomplete="off" autocapitalize="characters" placeholder="XXXXX-XXXXX"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none">
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#810505] text-white font-bold hover:bg-[#6A0404]">Verifikasi dan lanjutkan</button>
        </form>

        <form action="{{ route('logout') }}" method="POST" class="text-center border-t border-stone-100 pt-4">
            @csrf
            <button type="submit" class="text-xs font-semibold text-stone-500 hover:text-rose-700">Bukan akun Anda? Keluar</button>
        </form>
    </div>
</div>
@endsection
