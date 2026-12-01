<?php

namespace App\Support;

use InvalidArgumentException;

class TotpAuthenticator
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD_SECONDS = 30;

    private const DIGITS = 6;

    public function generateSecret(int $length = 32): string
    {
        if ($length < 16) {
            throw new InvalidArgumentException('TOTP secret length must be at least 16 characters.');
        }

        $secret = '';
        $maxIndex = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $secret;
    }

    public function provisioningUri(string $issuer, string $accountEmail, string $secret): string
    {
        $label = rawurlencode($issuer.':'.$accountEmail);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD_SECONDS,
        ], '', '&', PHP_QUERY_RFC3986);

        return "otpauth://totp/{$label}?{$query}";
    }

    public function verify(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalizedCode = preg_replace('/\s+/', '', $code) ?? '';

        if (! preg_match('/^\d{6}$/', $normalizedCode)) {
            return false;
        }

        $currentStep = intdiv($timestamp ?? time(), self::PERIOD_SECONDS);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $candidate = $this->codeForTimeStep($secret, $currentStep + $offset);

            if ($candidate !== null && hash_equals($candidate, $normalizedCode)) {
                return true;
            }
        }

        return false;
    }

    public function currentCode(string $secret, ?int $timestamp = null): string
    {
        $timeStep = intdiv($timestamp ?? time(), self::PERIOD_SECONDS);
        $code = $this->codeForTimeStep($secret, $timeStep);

        if ($code === null) {
            throw new InvalidArgumentException('Invalid Base32 TOTP secret.');
        }

        return $code;
    }

    /**
     * Generate one-time backup recovery codes.
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($chars) - 1;
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $partOne = '';
            $partTwo = '';

            for ($j = 0; $j < 4; $j++) {
                $partOne .= $chars[random_int(0, $maxIndex)];
                $partTwo .= $chars[random_int(0, $maxIndex)];
            }

            $codes[] = "{$partOne}-{$partTwo}";
        }

        return $codes;
    }

    private function codeForTimeStep(string $secret, int $timeStep): ?string
    {
        $binarySecret = $this->base32Decode($secret);

        if ($binarySecret === null || $binarySecret === '') {
            return null;
        }

        $binaryCounter = pack('N*', 0).pack('N*', $timeStep);
        $hash = hash_hmac('sha1', $binaryCounter, $binarySecret, true);
        $offset = ord($hash[19]) & 0x0F;

        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $truncated, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): ?string
    {
        $cleaned = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret) ?? '');

        if ($cleaned === '') {
            return null;
        }

        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $length = strlen($cleaned);

        for ($i = 0; $i < $length; $i++) {
            $position = strpos(self::ALPHABET, $cleaned[$i]);

            if ($position === false) {
                return null;
            }

            $buffer = ($buffer << 5) | $position;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
