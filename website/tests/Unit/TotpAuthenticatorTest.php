<?php

namespace Tests\Unit;

use App\Support\TotpAuthenticator;
use PHPUnit\Framework\TestCase;

class TotpAuthenticatorTest extends TestCase
{
    public function test_generates_secret_and_verifies_totp_codes_within_time_window(): void
    {
        $totp = new TotpAuthenticator;
        $secret = $totp->generateSecret();
        $fixedTimestamp = 1_700_000_000;

        $currentCode = $totp->currentCode($secret, $fixedTimestamp);
        $previousWindowCode = $totp->currentCode($secret, $fixedTimestamp - 30);
        $expiredCode = $totp->currentCode($secret, $fixedTimestamp - 120);

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
        $this->assertTrue($totp->verify($secret, $currentCode, 1, $fixedTimestamp));
        $this->assertTrue($totp->verify($secret, $previousWindowCode, 1, $fixedTimestamp));
        $this->assertFalse($totp->verify($secret, $expiredCode, 1, $fixedTimestamp));
        $this->assertFalse($totp->verify($secret, 'invalid', 1, $fixedTimestamp));
    }

    public function test_generates_formatted_recovery_codes_and_provisioning_uri(): void
    {
        $totp = new TotpAuthenticator;
        $codes = $totp->generateRecoveryCodes(8);
        $uri = $totp->provisioningUri('FurnitureStore', 'admin@example.com', 'JBSWY3DPEHPK3PXP');

        $this->assertCount(8, $codes);
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code);
        }
        $this->assertStringStartsWith('otpauth://totp/FurnitureStore%3Aadmin%40example.com?', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
    }
}
