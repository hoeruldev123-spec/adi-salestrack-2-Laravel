<?php

namespace App\Http\Resources\Master;

use App\Enums\CompanyVerification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $verification = $this->verification_status ?: CompanyVerification::VERIFIED->value;
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'npwp' => $this->npwp,
            'industry' => $this->industry,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'status' => $this->status,
            'verification_status' => $verification,
            'verification_label' => CompanyVerification::from($verification)->label(),
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator
                ? ['id' => $this->creator->id, 'name' => $this->creator->name]
                : null),
            'verified_by' => $this->verified_by,
            'verifier' => $this->whenLoaded('verifier', fn () => $this->verifier
                ? ['id' => $this->verifier->id, 'name' => $this->verifier->name]
                : null),
            'verified_at' => $this->verified_at?->toISOString(),
            'can' => $user ? [
                'update' => $user->can('update', $this->resource),
                'delete' => $user->can('delete', $this->resource),
                'verify' => $user->can('verify', $this->resource) && $verification !== CompanyVerification::VERIFIED->value,
            ] : null,
            'opportunities_count' => $this->whenCounted('opportunities'),
            'transactions_count' => $this->whenCounted('salesTransactions'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
