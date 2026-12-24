<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Support\GenderGuesser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    /** PNG 100x100 dan 20x20 (tanpa butuh ekstensi GD saat test). */
    private const PNG_100 = 'iVBORw0KGgoAAAANSUhEUgAAAGQAAABkCAIAAAD/gAIDAAAAoklEQVR42u3QMQEAMAgAoLkg5jSisazg5wMRiKx+7HwFsmTJkiVLlgJZsmTJkiVLgSxZsmTJkqVAlixZsmTJUiBLlixZsmQpkCVLlixZshTIkiVLlixZCmTJkiVLliwFsmTJkiVLlgJZsmTJkiVLgSxZsmTJkqVAlixZsmTJUiBLlixZsmQpkCVLlixZshTIkiVLlixZCmTJkiVLliwFsmRdGyx3AiZvgIDQAAAAAElFTkSuQmCC';

    private const PNG_20 = 'iVBORw0KGgoAAAANSUhEUgAAABQAAAAUCAIAAAAC64paAAAAHUlEQVR42mOUqzjBQC5gYqAAjGoe1TyqeVQz5ZoB5QABhnCDO9MAAAAASUVORK5CYII=';

    private function png(string $name, string $data = self::PNG_100): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode($data));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_upload_requires_authentication(): void
    {
        $this->postJson('/api/v1/profile/avatar', [])->assertUnauthorized();
    }

    public function test_user_can_upload_and_view_photo(): void
    {
        $user = $this->actor(Role::SALES_MANAGER->value);

        $res = $this->actingAs($user, 'sanctum')
            ->post('/api/v1/profile/avatar', [
                'photo' => $this->png('saya.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $file = $res->json('data.avatar_upload');
        $this->assertMatchesRegularExpression('/^'.$user->id.'-[a-z0-9]{32}\.png$/', $file);
        Storage::disk('public')->assertExists('avatars/'.$file);
        $this->assertSame($file, $user->fresh()->avatar_upload);

        // Disajikan tanpa login (dipakai di <img>).
        $this->get('/api/v1/avatars/'.$file)->assertOk();
    }

    public function test_new_upload_replaces_old_file(): void
    {
        $user = $this->actor(Role::SALES->value);
        $this->actingAs($user, 'sanctum');

        $first = $this->post('/api/v1/profile/avatar', ['photo' => $this->png('a.png')], ['Accept' => 'application/json'])
            ->json('data.avatar_upload');
        $second = $this->post('/api/v1/profile/avatar', ['photo' => $this->png('b.png')], ['Accept' => 'application/json'])
            ->json('data.avatar_upload');

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing('avatars/'.$first);
        Storage::disk('public')->assertExists('avatars/'.$second);
    }

    public function test_user_can_remove_uploaded_photo(): void
    {
        $user = $this->actor(Role::ADMIN->value);
        $this->actingAs($user, 'sanctum');

        $file = $this->post('/api/v1/profile/avatar', ['photo' => $this->png('a.png')], ['Accept' => 'application/json'])
            ->json('data.avatar_upload');

        $this->deleteJson('/api/v1/profile/avatar')
            ->assertOk()
            ->assertJsonPath('data.avatar_upload', null);

        Storage::disk('public')->assertMissing('avatars/'.$file);
    }

    public function test_upload_rejects_non_images_and_large_files(): void
    {
        $user = $this->actor(Role::SALES->value);
        $this->actingAs($user, 'sanctum');

        $this->post('/api/v1/profile/avatar', [
            'photo' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonStructure(['errors' => ['photo']]);

        $this->post('/api/v1/profile/avatar', [
            'photo' => $this->png('big.png')->size(3000),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonStructure(['errors' => ['photo']]);

        $this->post('/api/v1/profile/avatar', [
            'photo' => $this->png('tiny.png', self::PNG_20),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonStructure(['errors' => ['photo']]);

        $this->assertNull($user->fresh()->avatar_upload);
    }

    public function test_avatar_route_rejects_path_traversal(): void
    {
        $this->get('/api/v1/avatars/..%2F..%2F.env')->assertNotFound();
        $this->get('/api/v1/avatars/1-'.str_repeat('a', 32).'.jpg')->assertNotFound();
    }

    public function test_deleting_user_removes_uploaded_photo(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $sales = $this->actor(Role::SALES->value);
        Storage::disk('public')->put('avatars/'.$sales->id.'-'.str_repeat('b', 32).'.jpg', 'x');
        $sales->update(['avatar_upload' => $sales->id.'-'.str_repeat('b', 32).'.jpg']);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/users/{$sales->id}")->assertOk();

        Storage::disk('public')->assertMissing('avatars/'.$sales->id.'-'.str_repeat('b', 32).'.jpg');
    }

    public static function salesNames(): array
    {
        return [
            ['Azelia Nurul Fitria', 'FEMALE'],
            ['Rizky Pratama', 'MALE'],
            ['Dewi Lestari', 'FEMALE'],
            ['Ahmad Fauzan', 'MALE'],
            ['Siti Rahmawati', 'FEMALE'],
            ['Yusuf Hidayat', 'MALE'],
            ['Lina Marlina', 'FEMALE'],
            ['Fajar Nugroho', 'MALE'],
            ['Nina Oktaviani', 'FEMALE'],
            ['Agus Setiawan', 'MALE'],
            ['Xyz Qwerty', null],
        ];
    }

    #[DataProvider('salesNames')]
    public function test_gender_guesser_for_seeded_sales(string $name, ?string $expected): void
    {
        $this->assertSame($expected, GenderGuesser::guess($name));
    }

    public function test_leaderboard_includes_avatar_fields(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $sales->update(['gender' => 'FEMALE', 'avatar' => 'sales-wanita-17.jpg']);

        $board = app(\App\Services\Sales\SalesPerformanceService::class)->leaderboard(5);

        $this->assertSame('FEMALE', $board[0]['user']['gender']);
        $this->assertSame('SALES', $board[0]['user']['role']);
        $this->assertSame('sales-wanita-17.jpg', $board[0]['user']['avatar']);
        $this->assertArrayHasKey('avatar_upload', $board[0]['user']);
    }
}
