<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Role as RoleModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginRecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.recaptcha.enabled' => true,
            'services.recaptcha.secret_key' => 'test-secret',
            'services.recaptcha.verify_url' => self::VERIFY_URL,
        ]);

        $role = RoleModel::create(['name' => Role::ADMIN->value, 'description' => 'Admin']);
        User::factory()->create(['email' => 'admin@test.com', 'role_id' => $role->id]);
    }

    private function login(array $extra = [])
    {
        return $this->postJson('/api/v1/auth/login', array_merge([
            'email' => 'admin@test.com',
            'password' => 'password',
        ], $extra));
    }

    private function verify(string $token = 'valid-token')
    {
        return $this->postJson('/api/v1/auth/captcha', ['recaptcha_token' => $token]);
    }

    public function test_captcha_verification_issues_pass_that_allows_login(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);

        $pass = $this->verify()
            ->assertOk()
            ->assertJsonStructure(['data' => ['captcha_pass', 'expires_at']])
            ->json('data.captcha_pass');

        Http::assertSent(fn (HttpRequest $request) => $request->url() === self::VERIFY_URL
            && $request['secret'] === 'test-secret'
            && $request['response'] === 'valid-token');

        $this->login(['captcha_pass' => $pass])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user', 'expires_at']]);
    }

    public function test_captcha_verification_requires_token(): void
    {
        Http::fake();

        $this->postJson('/api/v1/auth/captcha', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token'])
            ->assertJsonPath('errors.recaptcha_token.0', 'Silakan centang "Saya bukan robot" terlebih dahulu.');

        Http::assertNothingSent();
    }

    public function test_captcha_verification_rejects_invalid_token(): void
    {
        Http::fake([self::VERIFY_URL => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ])]);

        $this->verify('bogus')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token'])
            ->assertJsonMissingPath('data.captcha_pass');
    }

    public function test_captcha_verification_fails_when_google_unreachable(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(null, 500)]);

        $this->verify('any')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token']);
    }

    public function test_login_rejected_without_captcha_pass(): void
    {
        Http::fake();

        $this->login()
            ->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_pass'])
            ->assertJsonMissingPath('data.token');

        Http::assertNothingSent();
    }

    public function test_login_rejected_with_forged_captcha_pass(): void
    {
        $this->login(['captcha_pass' => 'forged-value'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_pass']);
    }

    public function test_login_rejected_with_expired_captcha_pass(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);
        $pass = $this->verify()->json('data.captcha_pass');

        $this->travel(config('services.recaptcha.pass_ttl') + 1)->minutes();

        $this->login(['captcha_pass' => $pass])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_pass']);
    }

    public function test_login_rejected_when_captcha_pass_used_from_other_ip(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);
        $pass = $this->verify()->json('data.captcha_pass');

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->login(['captcha_pass' => $pass])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_pass']);
    }

    public function test_remember_me_issues_longer_lived_token(): void
    {
        config(['services.recaptcha.enabled' => false]);

        $short = $this->login()->assertOk()->assertJsonPath('data.remember', false);
        $long = $this->login(['remember' => true])->assertOk()->assertJsonPath('data.remember', true);

        $shortExp = \Illuminate\Support\Carbon::parse($short->json('data.expires_at'));
        $longExp = \Illuminate\Support\Carbon::parse($long->json('data.expires_at'));

        $this->assertEqualsWithDelta(now()->addHours(12)->getTimestamp(), $shortExp->getTimestamp(), 5);
        $this->assertEqualsWithDelta(now()->addDays(30)->getTimestamp(), $longExp->getTimestamp(), 5);
        $this->assertSame(2, \Laravel\Sanctum\PersonalAccessToken::whereNotNull('expires_at')->count());
    }

    public function test_expired_token_is_rejected(): void
    {
        config(['services.recaptcha.enabled' => false]);
        $token = $this->login()->json('data.token');

        $this->travel(13)->hours();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_captcha_verification_is_throttled(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);

        for ($i = 0; $i < 10; $i++) {
            $this->verify()->assertOk();
        }

        $this->verify()->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_recaptcha_not_required_when_disabled(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();

        $this->login()->assertOk();

        Http::assertNothingSent();
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        config(['services.recaptcha.enabled' => false]);

        for ($i = 0; $i < 5; $i++) {
            $this->login(['password' => 'wrong'])->assertUnauthorized();
        }

        $this->login()
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertHeader('Retry-After');
    }
}
