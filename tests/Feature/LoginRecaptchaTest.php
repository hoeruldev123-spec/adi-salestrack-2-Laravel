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

    public function test_login_succeeds_with_valid_recaptcha_token(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);

        $this->login(['recaptcha_token' => 'valid-token'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user']]);

        Http::assertSent(fn (HttpRequest $request) => $request->url() === self::VERIFY_URL
            && $request['secret'] === 'test-secret'
            && $request['response'] === 'valid-token');
    }

    public function test_login_rejected_without_recaptcha_token(): void
    {
        Http::fake();

        $this->login()
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token'])
            ->assertJsonPath('errors.recaptcha_token.0', 'Silakan centang "Saya bukan robot" terlebih dahulu.');

        Http::assertNothingSent();
    }

    public function test_login_rejected_with_invalid_recaptcha_token(): void
    {
        Http::fake([self::VERIFY_URL => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ])]);

        $this->login(['recaptcha_token' => 'bogus'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token'])
            ->assertJsonMissingPath('data.token');
    }

    public function test_login_rejected_when_google_unreachable(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(null, 500)]);

        $this->login(['recaptcha_token' => 'any'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token']);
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
