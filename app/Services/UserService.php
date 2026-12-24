<?php

namespace App\Services;

use App\Http\Controllers\Api\V1\AvatarController;
use App\Models\Role;
use App\Models\User;
use App\Support\DeletionGuard;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class UserService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->with('role')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($filters['role_id'] ?? null, fn ($query, $roleId) => $query->where('role_id', $roleId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        // Akun yang dinonaktifkan langsung keluar dari semua sesi.
        if ($user->wasChanged('status') && $user->status !== 'ACTIVE') {
            $user->tokens()->delete();
        }

        return $user->fresh('role');
    }

    public function delete(User $user): void
    {
        DeletionGuard::ensureUnused($user->id, [
            ['opportunities', 'user_id', 'opportunity'],
            ['sales_transactions', 'user_id', 'transaksi'],
        ], 'Pengguna');

        $upload = $user->avatar_upload;
        $user->delete();

        if ($upload) {
            Storage::disk('public')->delete(AvatarController::DIR.'/'.$upload);
        }
    }

    public function roles(): Collection
    {
        return Role::orderBy('id')->get();
    }
}
