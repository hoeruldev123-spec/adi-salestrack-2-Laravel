<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;

class SystemSettingService
{
    public function __construct(private readonly ActivityLogService $activityLog) {}

    /**
     * Konfigurasi yang dapat diubah Admin beserta nilai bawaannya. Nilai bawaan
     * dipakai selama belum pernah disimpan.
     *
     * @return array<string, array{default: string|int, description: string}>
     */
    private function definitions(): array
    {
        return [
            'company_name' => [
                'default' => 'PT All Data International',
                'description' => 'Nama perusahaan pada kop laporan',
            ],
            'company_address' => [
                'default' => '',
                'description' => 'Alamat perusahaan pada kop laporan',
            ],
            'session_hours' => [
                'default' => (int) config('auth.token_lifetime.default_hours', 12),
                'description' => 'Lama sesi login biasa (jam)',
            ],
            'remember_days' => [
                'default' => (int) config('auth.token_lifetime.remember_days', 30),
                'description' => 'Lama sesi login dengan Ingat saya (hari)',
            ],
            'import_max_rows' => [
                'default' => 1000,
                'description' => 'Jumlah baris maksimal per file impor',
            ],
        ];
    }

    /** @return array<string, string|int> */
    public function all(): array
    {
        $stored = SystemSetting::query()->pluck('value', 'key');

        return collect($this->definitions())
            ->map(function (array $definition, string $key) use ($stored) {
                $value = $stored->has($key) ? $stored[$key] : $definition['default'];

                return is_int($definition['default']) ? (int) $value : (string) $value;
            })
            ->all();
    }

    public function get(string $key): string|int
    {
        return $this->all()[$key];
    }

    /** Identitas perusahaan untuk kop laporan. */
    public function letterhead(): array
    {
        $settings = $this->all();

        return ['name' => $settings['company_name'], 'address' => $settings['company_address']];
    }

    public function update(array $values, User $user): array
    {
        $definitions = $this->definitions();
        $before = $this->all();
        $changed = [];

        foreach (array_intersect_key($values, $definitions) as $key => $value) {
            $value = (string) $value;

            if ($value === (string) $before[$key]) {
                continue;
            }

            SystemSetting::updateOrCreate(['key' => $key], [
                'value' => $value,
                'description' => $definitions[$key]['description'],
                'updated_by' => $user->id,
            ]);
            $changed[] = $definitions[$key]['description'];
        }

        if ($changed !== []) {
            $this->activityLog->record('UPDATE', 'Konfigurasi Sistem', 'Mengubah konfigurasi: '.implode(', ', $changed), user: $user);
        }

        return $this->all();
    }
}
