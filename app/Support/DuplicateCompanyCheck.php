<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Validation\Validator;

/**
 * Menolak company yang namanya (setelah dinormalisasi) atau NPWP-nya sudah
 * terdaftar, misalnya "PT ABC" vs "PT. ABC".
 */
final class DuplicateCompanyCheck
{
    public static function apply(Validator $validator, mixed $name, mixed $npwp, ?int $ignoreId): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $name = is_string($name) ? $name : null;
        $npwp = is_string($npwp) ? $npwp : null;

        if ($name !== null && trim($name) !== '') {
            $byName = Company::query()
                ->where('normalized_name', Company::normalizeName($name))
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->first();

            if ($byName) {
                $validator->errors()->add(
                    'name',
                    "Company dengan nama serupa sudah terdaftar: \"{$byName->name}\" (ID {$byName->id})."
                );
            }
        }

        $npwpDigits = Company::normalizeNpwp($npwp);
        if ($npwpDigits !== null) {
            $byNpwp = Company::query()
                ->where('npwp', $npwpDigits)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->first();

            if ($byNpwp) {
                $validator->errors()->add(
                    'npwp',
                    "NPWP ini sudah dipakai oleh \"{$byNpwp->name}\" (ID {$byNpwp->id})."
                );
            }
        }
    }
}
