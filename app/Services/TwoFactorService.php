<?php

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
