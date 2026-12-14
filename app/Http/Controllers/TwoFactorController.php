<?php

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
