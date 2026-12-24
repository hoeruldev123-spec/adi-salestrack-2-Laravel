<?php

namespace App\Models;

use App\Support\LogsUserActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role_id', 'status', 'gender', 'phone', 'position', 'address', 'bio', 'avatar', 'avatar_upload'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, LogsUserActivity;

    protected string $activityModule = 'Pengguna';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function salesTargets(): HasMany
    {
        return $this->hasMany(SalesTarget::class);
    }

    public function salesTransactions(): HasMany
    {
        return $this->hasMany(SalesTransaction::class);
    }

    public function forecastRuns(): HasMany
    {
        return $this->hasMany(ForecastRun::class, 'created_by');
    }

    public function ownedForecastRuns(): HasMany
    {
        return $this->hasMany(ForecastRun::class, 'user_id');
    }

    public function salesActivities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Data ringkas untuk menampilkan nama + foto profil (dashboard, ranking).
     * Frontend memilih foto dari role/gender/avatar/avatar_upload.
     */
    public function avatarSummary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role?->name,
            'gender' => $this->gender,
            'avatar' => $this->avatar,
            'avatar_upload' => $this->avatar_upload,
        ];
    }

    public function hasRole(string $role): bool
    {
        return $this->role?->name === $role;
    }
}
