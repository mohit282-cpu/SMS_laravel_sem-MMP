<?php

namespace Tests\Feature;

use App\Helpers\NepaliHelper;
use App\Helpers\Qs;
use App\Services\BikramSambatService;
use App\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PrePublishChecklistTest extends TestCase
{
    public function test_timezone_is_asia_kathmandu_and_bs_year_rollover_converts_cleanly(): void
    {
        $this->assertSame('Asia/Kathmandu', config('app.timezone'));

        $bs = app(BikramSambatService::class);

        // Chaitra end -> Baisakh 1 rollover
        $baisakh1 = $bs->bsToAd('2082-01-01');
        $this->assertIsArray($baisakh1);
        $this->assertNotEmpty($baisakh1['ad_date'] ?? null);

        $roundTrip = $bs->adToBs($baisakh1['ad_date']);
        $this->assertSame('2082-01-01', $roundTrip['bs_date'] ?? null);

        $dual = NepaliHelper::formatDualDate($baisakh1['ad_date']);
        $this->assertStringContainsString('2082', $dual);
    }

    public function test_malformed_hashids_decode_safely_and_never_return_500(): void
    {
        $this->assertSame('', Qs::decodeHash('!!!invalid-hashid!!!'));
        $this->assertSame([], Qs::decodeHash('!!!invalid-hashid!!!', false));

        $encoded = Qs::hash(42);
        $this->assertSame('42', Qs::decodeHash($encoded));

        $res = $this->get('/errors/404');
        $res->assertStatus(404);
    }

    public function test_custom_error_pages_render_with_correct_status_codes(): void
    {
        foreach ([403, 404, 419, 500, 503] as $code) {
            $res = $this->get("/errors/{$code}");
            $res->assertStatus($code);
        }
    }

    public function test_security_headers_and_hsts_on_https(): void
    {
        $res = $this->get('https://localhost/ready');
        $res->assertStatus(200);
        $this->assertSame('SAMEORIGIN', $res->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $res->headers->get('Referrer-Policy'));
        $this->assertStringContainsString('max-age=31536000', (string) $res->headers->get('Strict-Transport-Security'));
    }

    public function test_login_transparently_rehashes_legacy_bcrypt_password_to_argon2id(): void
    {
        if (config('hashing.driver') !== 'argon2id') {
            $this->markTestSkipped('Configured hashing driver is not argon2id.');
        }

        $password = 'RehashCheck@2026!';
        $legacyHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);

        $email = 'rehash_' . uniqid() . '@example.test';
        $user = User::create([
            'name' => 'Rehash Test User',
            'email' => $email,
            'username' => 'rehash_' . uniqid(),
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 10)),
            'user_type' => 'student',
            'password' => $legacyHash,
        ]);

        try {
            $this->assertTrue(Hash::needsRehash($user->password));

            $response = $this->post('/login', [
                'identity' => $email,
                'password' => $password,
            ]);
            $response->assertRedirect('/home');

            $user->refresh();
            $this->assertFalse(Hash::needsRehash($user->password));
            $this->assertStringStartsWith('$argon2id$', $user->password);
            $this->assertTrue(Hash::check($password, $user->password));
        } finally {
            $user->forceDelete();
        }
    }
}
