#!/usr/bin/env python3
"""Apply security + scoped menu-cache changes to the latest Kelompok-8_PWA checkout.

Run this script from the root of a clean clone of the organization repository:
    python3 apply_security_cache_patch.py

The script backs up every modified existing file under .git/patch-backups/.
It does not commit or push anything.
"""
from __future__ import annotations

import subprocess
import sys
from datetime import datetime
from pathlib import Path

ROOT = Path.cwd()


def fail(message: str) -> None:
    print(f"ERROR: {message}", file=sys.stderr)
    raise SystemExit(1)


def replace_once(path: str, source: str, old: str, new: str) -> str:
    count = source.count(old)
    if count != 1:
        fail(f"Expected one matching code block in {path}, found {count}. No files have been written yet.")
    return source.replace(old, new, 1)


if not (ROOT / "composer.json").is_file() or not (ROOT / "routes/web.php").is_file():
    fail("Run this script from the Kelompok-8_PWA project root (the folder containing composer.json).")

# Refuse to patch the old personal/friend repository by mistake.
remote = subprocess.run(
    ["git", "remote", "get-url", "origin"],
    cwd=ROOT,
    capture_output=True,
    text=True,
)
if remote.returncode != 0:
    fail("Git remote 'origin' is missing. Clone the organization repository first.")
remote_url = remote.stdout.strip().lower().removesuffix(".git").replace(" ", "")
if not remote_url.endswith("teknologirekayasainternetb24/kelompok-8_pwa"):
    fail(f"origin points to {remote.stdout.strip()}, not TeknologiRekayasaInternetB24/Kelompok-8_PWA.")

# Build all changes in memory first. If any source block does not match, nothing is written.
changed: dict[str, str] = {}

# routes/web.php
path = "routes/web.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "use App\\Http\\Controllers\\CustomerController;",
    "use App\\Http\\Controllers\\CustomerController;\nuse App\\Http\\Controllers\\TwoFactorController;"
)
s = replace_once(path, s,
    "Route::post('/login', [AuthController::class, 'login']);",
    "Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');"
)
s = replace_once(path, s,
    "Route::post('/register', [AuthController::class, 'register']);",
    "Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');"
)
s = replace_once(path, s,
"""Route::middleware('auth')->group(function () {
    Route::get('/pesanan-saya', [AuthController::class, 'myOrders'])->name('my-orders');
});""",
"""Route::middleware('auth')->group(function () {
    Route::get('/pesanan-saya', [AuthController::class, 'myOrders'])->name('my-orders');

    // Pengaturan keamanan dan autentikasi dua faktor (TOTP).
    Route::get('/account/security', [TwoFactorController::class, 'settings'])->name('two-factor.settings');
    Route::post('/account/security/setup', [TwoFactorController::class, 'startSetup'])
        ->middleware('throttle:5,1')
        ->name('two-factor.setup');
    Route::post('/account/security/confirm', [TwoFactorController::class, 'confirmSetup'])
        ->middleware('throttle:5,1')
        ->name('two-factor.confirm');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('two-factor.verify');
    Route::delete('/account/security/two-factor', [TwoFactorController::class, 'disable'])
        ->middleware('throttle:5,1')
        ->name('two-factor.disable');
});""")
changed[path] = s

# app/Models/User.php
path = "app/Models/User.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "#[Hidden(['password', 'remember_token'])]",
    "#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]"
)
s = replace_once(path, s,
"""            'password' => 'hashed',
        ];""",
"""            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_used_step' => 'integer',
        ];""")
s = replace_once(path, s,
"""    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }""",
"""    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Two-factor authentication is active only after the setup code is confirmed.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null
            && $this->two_factor_confirmed_at !== null;
    }""")
changed[path] = s

# app/Http/Controllers/AuthController.php
path = "app/Http/Controllers/AuthController.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "'password' => ['required', 'confirmed', Password::min(6)],",
    "'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],"
)
s = replace_once(path, s,
"""        Auth::login($user);

        return redirect()->route('home')""",
"""        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')""")
changed[path] = s

# app/Http/Controllers/CustomerController.php
path = "app/Http/Controllers/CustomerController.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "use Illuminate\\Support\\Facades\\DB;",
    "use Illuminate\\Support\\Facades\\Cache;\nuse Illuminate\\Support\\Facades\\DB;"
)
s = replace_once(path, s,
"""        $dailyMenus = DailyMenu::with('foodItem.category')
            ->where('day_of_week', $selectedDay)
            ->where('is_available', true)
            ->get();

        $categories = Category::withCount(['foodItems'])->get();""",
"""        // Public catalog data only: short TTL keeps the homepage responsive
        // without caching customer accounts, carts, orders, or live checkout quotas.
        $dailyMenus = Cache::remember(
            "home.daily-menus.{$selectedDay}",
            now()->addSeconds(config('menu-cache.daily_menu_ttl_seconds', 180)),
            fn () => DailyMenu::with('foodItem.category')
                ->where('day_of_week', $selectedDay)
                ->where('is_available', true)
                ->get(),
        );

        $categories = Cache::remember(
            'home.categories',
            now()->addSeconds(config('menu-cache.categories_ttl_seconds', 600)),
            fn () => Category::withCount(['foodItems'])->get(),
        );""")
s = replace_once(path, s,
"""        $order = DB::transaction(function () use ($validated): Order {
            $deliveryDay = strtolower(date('l', strtotime($validated['delivery_date'])));""",
"""        $deliveryDay = strtolower(date('l', strtotime($validated['delivery_date'])));

        $order = DB::transaction(function () use ($validated, $deliveryDay): Order {""")
s = replace_once(path, s,
"""        return redirect()->route('tracking', ['number' => $order->order_number])
            ->with('success', 'Pesanan Anda berhasil dibuat! Nomor pesanan Anda adalah '.$order->order_number);""",
"""        // ordered_count is updated with a query-builder increment, so explicitly
        // evict this day's catalog cache after the transaction commits.
        Cache::forget("home.daily-menus.{$deliveryDay}");

        return redirect()->route('tracking', ['number' => $order->order_number])
            ->with('success', 'Pesanan Anda berhasil dibuat! Nomor pesanan Anda adalah '.$order->order_number);""")
changed[path] = s

# app/Providers/AppServiceProvider.php
changed["app/Providers/AppServiceProvider.php"] = r'''<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\DailyMenu;
use App\Models\FoodItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The homepage catalog depends on categories, food items, and daily menus.
        $flushHomeMenuCache = static function (): void {
            foreach ([
                'monday', 'tuesday', 'wednesday', 'thursday',
                'friday', 'saturday', 'sunday',
            ] as $day) {
                Cache::forget("home.daily-menus.{$day}");
            }

            Cache::forget('home.categories');
        };

        foreach ([Category::class, FoodItem::class, DailyMenu::class] as $model) {
            $model::saved(static function ($record) use ($flushHomeMenuCache): void {
                $flushHomeMenuCache();
            });

            $model::deleted(static function ($record) use ($flushHomeMenuCache): void {
                $flushHomeMenuCache();
            });
        }
    }
}
'''

# app/Providers/Filament/AdminPanelProvider.php
path = "app/Providers/Filament/AdminPanelProvider.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "use Filament\\Http\\Middleware\\Authenticate;",
    "use App\\Http\\Middleware\\RequireTwoFactorAuthentication;\nuse Filament\\Http\\Middleware\\Authenticate;"
)
s = replace_once(path, s,
"""                NavigationItem::make('Buka Website Utama')
                    ->url('/', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-globe-alt')
                    ->group('Navigasi Eksternal')
                    ->sort(100),""",
"""                NavigationItem::make('Buka Website Utama')
                    ->url('/', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-globe-alt')
                    ->group('Navigasi Eksternal')
                    ->sort(100),
                NavigationItem::make('Pengaturan Keamanan')
                    ->url('/account/security')
                    ->icon('heroicon-o-lock-closed')
                    ->group('Sistem')
                    ->sort(99),""")
s = replace_once(path, s,
"""            ->authMiddleware([
                Authenticate::class,
            ]);""",
"""            ->authMiddleware([
                Authenticate::class,
                RequireTwoFactorAuthentication::class,
            ]);""")
changed[path] = s

# bootstrap/app.php
path = "bootstrap/app.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "use Illuminate\\Http\\Request;",
    "use App\\Http\\Middleware\\RequireTwoFactorAuthentication;\nuse Illuminate\\Http\\Request;"
)
s = replace_once(path, s,
"""    ->withMiddleware(function (Middleware $middleware): void {
        //
    })""",
"""    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', RequireTwoFactorAuthentication::class);
    })""")
changed[path] = s

# resources/views/layouts/app.blade.php
path = "resources/views/layouts/app.blade.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
"""                    <a href="{{ route('my-orders') }}" class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl {{ request()->routeIs('my-orders') ? 'bg-red-100 text-[#810505] border border-red-300' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }} transition-colors" title="Riwayat Pesanan Saya">
                        <i data-lucide="receipt" class="w-4 h-4 text-[#810505]"></i>
                        <span class="hidden sm:inline">Pesanan Saya</span>
                    </a>""",
"""                    <a href="{{ route('my-orders') }}" class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl {{ request()->routeIs('my-orders') ? 'bg-red-100 text-[#810505] border border-red-300' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }} transition-colors" title="Riwayat Pesanan Saya">
                        <i data-lucide="receipt" class="w-4 h-4 text-[#810505]"></i>
                        <span class="hidden sm:inline">Pesanan Saya</span>
                    </a>

                    <a href="{{ route('two-factor.settings') }}" class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl {{ request()->routeIs('two-factor.*') ? 'bg-red-100 text-[#810505] border border-red-300' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }} transition-colors" title="Pengaturan Keamanan">
                        <i data-lucide="shield-check" class="w-4 h-4 text-[#810505]"></i>
                        <span class="hidden sm:inline">Keamanan</span>
                    </a>""")
s = replace_once(path, s,
    "        @if ($errors->any())",
    """        @if (session('warning'))
            <div class="p-4 mb-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                {{ session('warning') }}
            </div>
        @endif

        @if ($errors->any())"""
)
changed[path] = s

# resources/views/auth/register.blade.php
path = "resources/views/auth/register.blade.php"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s, 'placeholder="Min. 6 karakter"', 'placeholder="Min. 8 karakter, huruf & angka"')
changed[path] = s

# .env.example
path = ".env.example"
s = (ROOT / path).read_text(encoding="utf-8")
s = replace_once(path, s,
    "CACHE_STORE=database\n# CACHE_PREFIX=",
    "CACHE_STORE=database\nMENU_DAILY_CACHE_TTL=180\nMENU_CATEGORIES_CACHE_TTL=600\n# CACHE_PREFIX="
)
changed[path] = s

# README.md
path = "README.md"
s = (ROOT / path).read_text(encoding="utf-8")
if "## Keamanan Akun & Pengelolaan Cache" in s:
    fail("README.md already contains the security/cache section. Check whether this patch was already applied.")
s += r'''

## Keamanan Akun & Pengelolaan Cache

### Password dan autentikasi
- Password akun disimpan dalam bentuk hash menggunakan Laravel's hashed password cast, bukan plaintext.
- Password baru minimal 8 karakter dan wajib mengandung huruf serta angka.
- Endpoint login dibatasi maksimal 5 percobaan per menit untuk mengurangi risiko brute force.
- Autentikasi dua faktor menggunakan TOTP yang kompatibel dengan Google Authenticator, Authy, 2FAS, atau aplikasi authenticator lain.
- Aktivasi 2FA dikonfirmasi dengan kode 6 digit. Pengguna mendapat 10 recovery code sekali pakai.
- 2FA diwajibkan untuk administrator sebelum membuka panel admin. Pelanggan dapat mengaktifkannya secara opsional.
- Secret TOTP disimpan dalam bentuk terenkripsi. Recovery code disimpan dalam bentuk hash.

Buka **Keamanan** setelah login atau kunjungi `/account/security`. Saat mengaktifkan 2FA, pilih opsi *Enter setup key* di aplikasi authenticator dan masukkan secret yang ditampilkan, lalu verifikasi kode 6 digit.

### Cache
Aplikasi hanya menyimpan data katalog publik yang aman untuk di-cache:
- Menu harian: 180 detik (3 menit).
- Kategori menu: 600 detik (10 menit).

Nilai dapat diubah melalui `MENU_DAILY_CACHE_TTL` dan `MENU_CATEGORIES_CACHE_TTL` di file `.env`. Cache katalog otomatis dihapus ketika kategori, makanan, atau jadwal menu berubah. Cache hari terkait juga dihapus setelah transaksi memperbarui kuota. Data akun, password, keranjang, dan transaksi tidak di-cache.
'''
changed[path] = s

# New files
new_files = {
"app/Services/TwoFactorService.php": r'''<?php

namespace App\Services;

use App\Models\User;

class TwoFactorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        $bytes = random_bytes(20);
        $bits = '';

        foreach (unpack('C*', $bytes) as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $secret = '';

        foreach (str_split($bits, 5) as $chunk) {
            $secret .= self::BASE32_ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $secret;
    }

    public function provisioningUri(User $user, string $secret): string
    {
        $issuer = (string) config('app.name', 'Laravel');
        $label = rawurlencode($issuer.':'.$user->email);

        return "otpauth://totp/{$label}?secret={$secret}&issuer=".rawurlencode($issuer)
            .'&algorithm=SHA1&digits=6&period=30';
    }

    /** Returns the matched time-step so the same TOTP cannot be replayed. */
    public function verifyCode(string $secret, string $code, ?int $lastUsedStep = null): ?int
    {
        $code = trim($code);

        if (! preg_match('/^\d{6}$/D', $code)) {
            return null;
        }

        $key = $this->decodeBase32($secret);

        if ($key === '') {
            return null;
        }

        $currentStep = intdiv(now()->timestamp, 30);

        foreach ([$currentStep - 1, $currentStep, $currentStep + 1] as $step) {
            if ($step < 0 || ($lastUsedStep !== null && $step <= $lastUsedStep)) {
                continue;
            }

            if (hash_equals($this->totp($key, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /** @return array<int, string> */
    public function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];

        for ($index = 0; $index < $count; $index++) {
            $raw = strtoupper(bin2hex(random_bytes(5)));
            $codes[] = substr($raw, 0, 5).'-'.substr($raw, 5, 5);
        }

        return $codes;
    }

    private function totp(string $key, int $step): string
    {
        $high = intdiv($step, 0x100000000);
        $low = $step % 0x100000000;
        $counter = pack('N2', $high, $low);
        $digest = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($digest[19]) & 0x0f;

        $binary = ((ord($digest[$offset]) & 0x7f) << 24)
            | ((ord($digest[$offset + 1]) & 0xff) << 16)
            | ((ord($digest[$offset + 2]) & 0xff) << 8)
            | (ord($digest[$offset + 3]) & 0xff);

        return str_pad((string) ($binary % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private function decodeBase32(string $secret): string
    {
        $secret = strtoupper(rtrim($secret, '='));
        $buffer = 0;
        $bitsLeft = 0;
        $decoded = '';

        foreach (str_split($secret) as $character) {
            $value = strpos(self::BASE32_ALPHABET, $character);

            if ($value === false) {
                return '';
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $decoded .= chr(($buffer >> $bitsLeft) & 0xff);
                $buffer &= (1 << $bitsLeft) - 1;
            }
        }

        return $decoded;
    }
}
''',
"app/Http/Middleware/RequireTwoFactorAuthentication.php": r'''<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.challenge', 'two-factor.verify', 'logout')) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            if ((int) $request->session()->get('two_factor_verified_user_id') !== (int) $user->getKey()) {
                $request->session()->put('url.intended', $request->fullUrl());

                return redirect()->route('two-factor.challenge');
            }

            return $next($request);
        }

        // Admin accounts must enroll in 2FA before accessing protected pages.
        if ($user->isAdmin() && ! $request->routeIs(
            'two-factor.settings',
            'two-factor.setup',
            'two-factor.confirm',
        )) {
            return redirect()->route('two-factor.settings')
                ->with('warning', 'Aktifkan autentikasi dua faktor terlebih dahulu untuk mengakses panel administrator.');
        }

        return $next($request);
    }
}
''',
"app/Http/Controllers/TwoFactorController.php": r'''<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function settings(Request $request, TwoFactorService $twoFactor): View
    {
        $encryptedSecret = $request->session()->get('two_factor_setup_secret');
        $setupSecret = $encryptedSecret ? Crypt::decryptString($encryptedSecret) : null;

        return view('auth.two-factor-settings', [
            'user' => $request->user(),
            'setupSecret' => $setupSecret,
            'provisioningUri' => $setupSecret
                ? $twoFactor->provisioningUri($request->user(), $setupSecret)
                : null,
        ]);
    }

    public function startSetup(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $validated = $request->validate(['password' => ['required', 'string']]);
        /** @var User $user */
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return back()->withErrors(['two_factor' => 'Autentikasi dua faktor sudah aktif.']);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password saat ini tidak benar.']);
        }

        $request->session()->put(
            'two_factor_setup_secret',
            Crypt::encryptString($twoFactor->generateSecret()),
        );

        return redirect()->route('two-factor.settings')
            ->with('success', 'Secret autentikator berhasil dibuat. Tambahkan ke aplikasi authenticator lalu konfirmasi kodenya.');
    }

    public function confirmSetup(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'digits:6']]);
        /** @var User $user */
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return back()->withErrors(['two_factor' => 'Autentikasi dua faktor sudah aktif.']);
        }

        $encryptedSecret = $request->session()->get('two_factor_setup_secret');

        if (! $encryptedSecret) {
            return back()->withErrors(['code' => 'Mulai proses pengaturan 2FA terlebih dahulu.']);
        }

        $secret = Crypt::decryptString($encryptedSecret);
        $matchedStep = $twoFactor->verifyCode($secret, $validated['code']);

        if ($matchedStep === null) {
            return back()->withErrors(['code' => 'Kode autentikator tidak valid atau sudah kedaluwarsa.']);
        }

        $recoveryCodes = $twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(
                static fn (string $code): string => Hash::make($code),
                $recoveryCodes,
            ),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_step' => $matchedStep,
        ])->save();

        $request->session()->forget('two_factor_setup_secret');
        $request->session()->put('two_factor_verified_user_id', $user->getKey());

        return redirect()->route('two-factor.settings')
            ->with('success', 'Autentikasi dua faktor berhasil diaktifkan.')
            ->with('recovery_codes', $recoveryCodes);
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route($user->isAdmin() ? 'two-factor.settings' : 'home');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'required_without:recovery_code', 'digits:6'],
            'recovery_code' => ['nullable', 'required_without:code', 'string', 'max:32'],
        ]);
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route($user->isAdmin() ? 'two-factor.settings' : 'home');
        }

        $verified = false;

        if (! empty($validated['code'])) {
            $matchedStep = $twoFactor->verifyCode(
                $user->two_factor_secret,
                $validated['code'],
                $user->two_factor_last_used_step,
            );

            if ($matchedStep !== null) {
                $user->forceFill(['two_factor_last_used_step' => $matchedStep])->save();
                $verified = true;
            }
        } else {
            $recoveryCodes = $user->two_factor_recovery_codes ?? [];
            $submittedCode = strtoupper(trim($validated['recovery_code']));

            foreach ($recoveryCodes as $index => $hashedCode) {
                if (Hash::check($submittedCode, $hashedCode)) {
                    unset($recoveryCodes[$index]);
                    $user->forceFill([
                        'two_factor_recovery_codes' => array_values($recoveryCodes),
                    ])->save();
                    $verified = true;
                    break;
                }
            }
        }

        if (! $verified) {
            return back()->withErrors([
                'code' => 'Kode autentikator atau recovery code tidak valid atau sudah digunakan.',
            ]);
        }

        $request->session()->put('two_factor_verified_user_id', $user->getKey());
        $request->session()->regenerate();

        return redirect()->intended($user->isAdmin() ? '/admin' : route('home'))
            ->with('success', 'Verifikasi dua faktor berhasil.');
    }

    public function disable(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isAdmin()) {
            return back()->withErrors([
                'two_factor' => '2FA wajib aktif untuk akun administrator dan tidak dapat dinonaktifkan.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password saat ini tidak benar.']);
        }

        $matchedStep = $twoFactor->verifyCode(
            $user->two_factor_secret,
            $validated['code'],
            $user->two_factor_last_used_step,
        );

        if ($matchedStep === null) {
            return back()->withErrors(['code' => 'Kode autentikator tidak valid atau sudah digunakan.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_step' => null,
        ])->save();

        $request->session()->forget(['two_factor_verified_user_id', 'two_factor_setup_secret']);

        return redirect()->route('two-factor.settings')
            ->with('success', 'Autentikasi dua faktor berhasil dinonaktifkan.');
    }
}
''',
"database/migrations/2026_12_15_000000_add_two_factor_fields_to_users_table.php": r'''<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable();
            $table->json('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_used_step')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'two_factor_last_used_step',
            ]);
        });
    }
};
''',
"resources/views/auth/two-factor-settings.blade.php": r'''@extends('layouts.app')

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
''',
"resources/views/auth/two-factor-challenge.blade.php": r'''@extends('layouts.app')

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
''',
"config/menu-cache.php": r'''<?php

return [
    // Short cache for menu data displayed on the public homepage.
    'daily_menu_ttl_seconds' => (int) env('MENU_DAILY_CACHE_TTL', 180),
    'categories_ttl_seconds' => (int) env('MENU_CATEGORIES_CACHE_TTL', 600),
];
''',
"database/migrations/2026_12_15_000000_add_two_factor_fields_to_users_table.php": None,
"tests/Feature/SecurityFeaturesTest.php": r'''<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('stores newly registered passwords as hashes', function () {
    $password = 'StrongPass123';

    $this->post(route('register'), [
        'name' => 'Test Customer',
        'email' => 'security-test@example.com',
        'phone' => '081234567890',
        'address' => 'Jl. Pengujian No. 1',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertRedirect(route('home'));

    $user = User::where('email', 'security-test@example.com')->firstOrFail();

    expect($user->password)->not->toBe($password);
    expect(Hash::check($password, $user->password))->toBeTrue();
});

it('requires an enrolled user to complete two-factor authentication before accessing account routes', function () {
    $user = User::create([
        'name' => '2FA Customer',
        'email' => 'two-factor-test@example.com',
        'password' => Hash::make('StrongPass123'),
        'role' => 'customer',
    ]);

    $user->forceFill([
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
        'two_factor_recovery_codes' => [Hash::make('ABCDE-12345')],
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->actingAs($user)
        ->get(route('my-orders'))
        ->assertRedirect(route('two-factor.challenge'));

    $this->post(route('two-factor.verify'), [
        'recovery_code' => 'ABCDE-12345',
    ])->assertRedirect(route('my-orders'));

    expect($user->fresh()->two_factor_recovery_codes)->toBe([]);
});

it('requires administrators to enroll in two-factor authentication before accessing protected pages', function () {
    $admin = User::create([
        'name' => 'Test Administrator',
        'email' => 'admin-security-test@example.com',
        'password' => Hash::make('StrongPass123'),
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertRedirect(route('two-factor.settings'));
});
'''
}

# Migration file content is assigned separately to keep the dictionary obvious.
new_files["database/migrations/2026_12_15_000000_add_two_factor_fields_to_users_table.php"] = r'''<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable();
            $table->json('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_used_step')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'two_factor_last_used_step',
            ]);
        });
    }
};
'''

# Ensure no tracked target file has uncommitted local edits before writing.
for target in changed:
    check = subprocess.run(
        ["git", "status", "--porcelain", "--", target],
        cwd=ROOT,
        capture_output=True,
        text=True,
        check=True,
    )
    if check.stdout.strip():
        fail(f"{target} has staged or unstaged local changes. Commit or back them up before applying this patch.")

# Existing new-file targets must not be overwritten.
for target in new_files:
    if (ROOT / target).exists():
        fail(f"{target} already exists. Move it aside and inspect it before applying this patch.")

backup_dir = ROOT / ".git" / "patch-backups" / datetime.now().strftime("security-cache-%Y%m%d-%H%M%S")
backup_dir.mkdir(parents=True, exist_ok=True)
for target in changed:
    source_path = ROOT / target
    backup_path = backup_dir / target
    backup_path.parent.mkdir(parents=True, exist_ok=True)
    backup_path.write_bytes(source_path.read_bytes())

for target, content in changed.items():
    destination = ROOT / target
    destination.write_text(content, encoding="utf-8")

for target, content in new_files.items():
    destination = ROOT / target
    destination.parent.mkdir(parents=True, exist_ok=True)
    destination.write_text(content, encoding="utf-8")

print("Security + cache patch applied.")
print(f"Backup of modified existing files: {backup_dir.relative_to(ROOT)}")
print("Changed files:")
for target in sorted([*changed.keys(), *new_files.keys()]):
    print(f"  - {target}")
print("\nNext steps:")
print("  1. Review: git diff")
print("  2. Run migrations: php artisan migrate")
print("  3. Run tests: php artisan test")
print("  4. Run app: composer run dev")
print("\nThis script does not commit or push to GitHub.")
