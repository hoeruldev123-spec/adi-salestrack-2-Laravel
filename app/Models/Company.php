<?php

namespace App\Models;

use App\Support\LogsUserActivity;
use App\Enums\CompanyVerification;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'npwp', 'industry', 'email', 'phone', 'address', 'status',
    'verification_status', 'created_by', 'verified_by', 'verified_at',
])]
class Company extends Model
{
    use HasFactory, LogsUserActivity;

    protected string $activityModule = 'Pelanggan';

    /**
     * Bentuk badan usaha yang diabaikan saat membandingkan nama, sehingga
     * "PT ABC", "PT. ABC", "ABC, Tbk" dianggap company yang sama.
     */
    private const LEGAL_FORMS = ['pt', 'cv', 'tbk', 'persero', 'ud', 'pd', 'perum', 'firma', 'fa'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Company $company) {
            if ($company->isDirty('name') || $company->normalized_name === null) {
                $company->normalized_name = self::normalizeName((string) $company->name);
            }

            if ($company->isDirty('npwp')) {
                $company->npwp = self::normalizeNpwp($company->npwp);
            }
        });
    }

    public static function normalizeName(string $name): string
    {
        $name = mb_strtolower($name);
        // Tanda baca jadi spasi: "PT.ABC" -> "pt abc"
        $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? $name;
        $words = array_filter(
            explode(' ', trim($name)),
            fn (string $word) => $word !== '' && ! in_array($word, self::LEGAL_FORMS, true)
        );

        // Kalau nama hanya berisi badan usaha (jarang), pakai apa adanya.
        $normalized = implode('', $words);

        return $normalized !== '' ? $normalized : str_replace(' ', '', trim($name));
    }

    public static function normalizeNpwp(?string $npwp): ?string
    {
        if ($npwp === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $npwp) ?? '';

        return $digits !== '' ? $digits : null;
    }

    /**
     * Cari company yang kemungkinan sama (nama ternormalisasi atau NPWP).
     */
    public static function findDuplicates(?string $name, ?string $npwp = null, ?int $ignoreId = null, int $limit = 5)
    {
        $normalized = $name !== null && trim($name) !== '' ? self::normalizeName($name) : null;
        $npwpDigits = self::normalizeNpwp($npwp);

        if ($normalized === null && $npwpDigits === null) {
            return collect();
        }

        return self::query()
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->where(function (Builder $q) use ($normalized, $npwpDigits) {
                if ($normalized !== null) {
                    $q->orWhere('normalized_name', $normalized);
                }
                if ($npwpDigits !== null) {
                    $q->orWhere('npwp', $npwpDigits);
                }
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    public static function findByName(string $name): ?self
    {
        return self::query()->where('normalized_name', self::normalizeName($name))->first();
    }

    /**
     * Dipakai saat Opportunity hanya mengirim client_name: pakai company yang
     * sudah ada (cek nama ternormalisasi), kalau tidak ada buat company baru.
     * Company yang bukan dibuat Admin berstatus belum diverifikasi.
     */
    public static function resolveByName(string $name, ?User $actor = null): self
    {
        $existing = self::findByName($name);
        if ($existing) {
            return $existing;
        }

        return self::create(array_merge(
            ['name' => $name, 'industry' => 'Technology'],
            self::ownershipAttributes($actor),
        ));
    }

    /**
     * Atribut verifikasi untuk company baru, tergantung siapa yang membuat.
     */
    public static function ownershipAttributes(?User $actor): array
    {
        $roleName = $actor?->role?->name;
        $trusted = $actor === null
            || $roleName === Role::ADMIN->value;

        return [
            'created_by' => $actor?->id,
            'verification_status' => $trusted
                ? CompanyVerification::VERIFIED->value
                : CompanyVerification::UNVERIFIED->value,
            'verified_by' => $trusted ? $actor?->id : null,
            'verified_at' => $trusted ? now() : null,
        ];
    }

    public function isVerified(): bool
    {
        return $this->verification_status !== CompanyVerification::UNVERIFIED->value;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function salesTransactions(): HasMany
    {
        return $this->hasMany(SalesTransaction::class);
    }
}
