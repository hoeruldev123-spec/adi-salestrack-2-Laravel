<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto profil yang diunggah user.
 *
 * File disimpan di storage/app/public/avatars (tidak ikut terhapus saat
 * deploy rsync) dan disajikan lewat GET /api/v1/avatars/{file}, sehingga
 * tidak bergantung pada symlink storage:link (aman di shared hosting) dan
 * tetap jalan lewat proxy Vite saat development.
 */
class AvatarController extends Controller
{
    public const DIR = 'avatars';

    public const MAX_KB = 2048;

    public function store(Request $request)
    {
        $request->validate([
            'photo' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.self::MAX_KB,
                'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000',
            ],
        ], [
            'photo.required' => 'Pilih foto yang akan diunggah.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Resolusi foto minimal 64x64 piksel.',
        ]);

        $user = $request->user();
        $file = $request->file('photo');
        $ext = strtolower($file->extension() ?: 'jpg');
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $name = $user->id.'-'.Str::lower(Str::random(32)).'.'.$ext;

        Storage::disk('public')->putFileAs(self::DIR, $file, $name);

        $old = $user->avatar_upload;
        $user->update(['avatar_upload' => $name]);

        if ($old && $old !== $name) {
            Storage::disk('public')->delete(self::DIR.'/'.$old);
        }

        return ApiResponse::success(new UserResource($user->fresh('role')), 'Foto profil berhasil diunggah');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user->avatar_upload) {
            Storage::disk('public')->delete(self::DIR.'/'.$user->avatar_upload);
            $user->update(['avatar_upload' => null]);
        }

        return ApiResponse::success(new UserResource($user->fresh('role')), 'Foto profil unggahan dihapus');
    }

    public function show(string $file)
    {
        $path = self::DIR.'/'.$file;
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
