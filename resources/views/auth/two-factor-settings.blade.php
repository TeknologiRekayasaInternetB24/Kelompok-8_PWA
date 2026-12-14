@extends('layouts.app')

@section('title', 'Keamanan Akun - Rumah Sarapan Pak Nardi')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl border border-stone-200 shadow-xl shadow-stone-200/50 p-6 sm:p-8 space-y-6">
        <div>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#810505] flex items-center justify-center">
                    <i data-lucide="shield-check" class="w-6 h-6"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold text-stone-900">Keamanan Akun</h1>
                    <p class="text-xs text-stone-500">Kelola autentikasi dua faktor untuk {{ $user->email }}</p>
                </div>
            </div>
            @if ($user->isAdmin())
                <p class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">
                    Akun administrator wajib mengaktifkan autentikasi dua faktor sebelum menggunakan panel admin.
                </p>
            @endif
        </div>

        @if (session('recovery_codes'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 space-y-3">
                <h2 class="font-bold text-emerald-900">Simpan recovery code sekarang</h2>
                <p class="text-xs text-emerald-800">Kode ini hanya ditampilkan satu kali. Simpan di tempat aman dan jangan bagikan kepada siapa pun.</p>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (session('recovery_codes') as $recoveryCode)
                        <code class="rounded-lg bg-white border border-emerald-200 px-3 py-2 text-center font-bold text-stone-800">{{ $recoveryCode }}</code>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($user->hasTwoFactorEnabled())
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="flex items-center gap-2 font-bold text-emerald-900">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    Autentikasi dua faktor aktif
                </div>
                <p class="mt-1 text-xs text-emerald-800">Setiap login baru memerlukan kode dari aplikasi authenticator atau recovery code.</p>
                <p class="mt-2 text-xs text-emerald-800">Recovery code tersisa: {{ count($user->two_factor_recovery_codes ?? []) }}</p>
            </div>

            @if ($user->isAdmin())
                <p class="text-sm text-stone-600">2FA tidak dapat dinonaktifkan untuk akun administrator.</p>
            @else
                <form action="{{ route('two-factor.disable') }}" method="POST" class="space-y-3 border-t border-stone-100 pt-5">
                    @csrf
                    @method('DELETE')
                    <h2 class="font-bold text-stone-900">Nonaktifkan 2FA</h2>
                    <p class="text-xs text-stone-500">Konfirmasi dengan password dan kode autentikator terbaru.</p>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Password saat ini"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none">
                    <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Kode 6 digit"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-stone-800 text-white font-bold text-sm hover:bg-black">Nonaktifkan autentikasi dua faktor</button>
                </form>
            @endif
        @else
            @if (! $setupSecret)
                <div class="space-y-3">
                    <h2 class="font-bold text-stone-900">Aktifkan autentikasi dua faktor</h2>
                    <p class="text-sm text-stone-600">Gunakan Google Authenticator, Authy, 2FAS, atau aplikasi TOTP lain. Password tetap diperlukan saat login, lalu aplikasi menghasilkan kode sekali pakai.</p>
                    <form action="{{ route('two-factor.setup') }}" method="POST" class="space-y-3">
                        @csrf
                        <label class="block text-xs font-semibold text-stone-700">Konfirmasi password akun</label>
                        <input type="password" name="password" required autocomplete="current-password" placeholder="Password saat ini"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-[#810505] focus:outline-none">
                        <button type="submit" class="w-full py-3 rounded-xl bg-[#810505] text-white font-bold hover:bg-[#6A0404]">Mulai pengaturan 2FA</button>
                    </form>
                </div>
            @else
                <div class="space-y-4">
                    <h2 class="font-bold text-stone-900">Tambahkan akun ke aplikasi authenticator</h2>
                    <ol class="list-decimal pl-5 space-y-2 text-sm text-stone-600">
                        <li>Buka aplikasi authenticator dan pilih opsi untuk menambahkan akun.</li>
                        <li>Pilih <strong>Enter setup key</strong> atau input manual.</li>
                        <li>Masukkan nama akun dan secret berikut. Pilih metode berbasis waktu (TOTP).</li>
                    </ol>
                    <div class="rounded-xl bg-stone-50 border border-stone-200 p-4 space-y-2">
                        <p class="text-xs font-semibold text-stone-500">Nama akun</p>
                        <p class="font-semibold text-stone-900">{{ config('app.name') }} — {{ $user->email }}</p>
                        <p class="text-xs font-semibold text-stone-500 pt-2">Secret key (jaga kerahasiaannya)</p>
                        <code class="block break-all text-lg font-extrabold tracking-wider text-[#810505]">{{ $setupSecret }}</code>
                        <p class="text-xs text-stone-500">Algoritma SHA1 · 6 digit · berganti setiap 30 detik</p>
                    </div>
                    <form action="{{ route('two-factor.confirm') }}" method="POST" class="space-y-3">
                        @csrf
                        <label class="block text-xs font-semibold text-stone-700">Masukkan kode 6 digit dari aplikasi</label>
                        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required
                               class="w-full px-3.5 py-3 rounded-xl border border-stone-300 text-center text-xl tracking-[0.4em] font-bold focus:ring-2 focus:ring-[#810505] focus:outline-none">
                        <button type="submit" class="w-full py-3 rounded-xl bg-[#810505] text-white font-bold hover:bg-[#6A0404]">Konfirmasi dan aktifkan 2FA</button>
                    </form>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
