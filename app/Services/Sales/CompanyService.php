<?php

namespace App\Services\Sales;

use App\Enums\CompanyVerification;
use App\Models\Company;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanyService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return Company::query()
            ->with(['creator:id,name', 'verifier:id,name'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('npwp', 'like', "%{$search}%"));
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when(
                $filters['verification_status'] ?? null,
                fn ($query, $verification) => $query->where('verification_status', $verification)
            )
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data, ?User $actor = null): Company
    {
        return Company::create(array_merge($data, Company::ownershipAttributes($actor)))
            ->load(['creator:id,name', 'verifier:id,name']);
    }

    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company->fresh(['creator:id,name', 'verifier:id,name']);
    }

    public function verify(Company $company, User $actor): Company
    {
        $company->update([
            'verification_status' => CompanyVerification::VERIFIED->value,
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        return $company->fresh(['creator:id,name', 'verifier:id,name']);
    }

    public function delete(Company $company): void
    {
        \App\Support\DeletionGuard::ensureUnused($company->id, [
            ['opportunities', 'company_id', 'opportunity'],
            ['sales_transactions', 'company_id', 'transaksi'],
        ], 'Klien');

        $company->delete();
    }
}
