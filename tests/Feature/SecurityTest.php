<?php

use App\Models\Aspiration;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('respons membawa header keamanan dan tanpa debug bocor', function () {
    Storage::fake('public');
    $res = $this->get('/');
    $res->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'accelerometer=(), autoplay=(), camera=(), display-capture=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()');
    expect($res->headers->get('Content-Security-Policy-Report-Only'))
        ->toContain("default-src 'self'")
        ->and($res->headers->has('Content-Security-Policy'))->toBeFalse();
    expect($res->headers->has('X-Powered-By'))->toBeFalse();
});

test('CSP dapat ditegakkan melalui konfigurasi', function () {
    config(['security.csp_enforce' => true]);

    $res = $this->get('/');

    expect($res->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->and($res->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

test('HSTS hanya dikirim pada permintaan HTTPS', function () {
    config(['security.hsts.enabled' => true]);

    $httpResponse = $this->get('/');
    $httpsResponse = $this->get('https://localhost/');

    expect($httpResponse->headers->has('Strict-Transport-Security'))->toBeFalse()
        ->and($httpsResponse->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000');

    config(['security.hsts.enabled' => false]);
    $disabledResponse = $this->get('https://localhost/');

    expect($disabledResponse->headers->has('Strict-Transport-Security'))->toBeFalse();
});

test('forwarded IP dan skema hanya dipercaya dari proxy yang terdaftar', function () {
    Route::get('/_test/proxy-info', function (Request $request) {
        return response()->json([
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]);
    });

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->withHeaders([
            'X-Forwarded-For' => '198.51.100.44',
            'X-Forwarded-Proto' => 'https',
        ]);

    config(['trustedproxy.proxies' => []]);
    $untrustedResponse = $this->getJson('/_test/proxy-info');

    $untrustedResponse->assertOk()
        ->assertJsonPath('ip', '203.0.113.10')
        ->assertJsonPath('secure', false);

    config(['trustedproxy.proxies' => ['203.0.113.0/24']]);
    $trustedResponse = $this->getJson('/_test/proxy-info');

    $trustedResponse->assertOk()
        ->assertJsonPath('ip', '198.51.100.44')
        ->assertJsonPath('secure', true);
});

test('POST PUT dan DELETE tanpa token CSRF dikembalikan sebagai 419', function () {
    $csrf = new class(app(), app(Encrypter::class)) extends ValidateCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    };
    app()->instance(ValidateCsrfToken::class, $csrf);

    $this->post('/aspirasi', ['message' => 'Pesan yang harus diblokir'])->assertStatus(419);
    $this->put('/dashboard/settings', ['settings' => []])->assertStatus(419);
    $this->delete('/dashboard/sessions')->assertStatus(419);

    expect(Aspiration::count())->toBe(0);
});
