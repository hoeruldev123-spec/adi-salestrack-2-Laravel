<?php

namespace App\Http\Resources\Sales;

use App\Enums\ValidationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_number' => $this->transaction_number,
            'opportunity' => $this->whenLoaded('opportunity', fn () => $this->opportunity ? [
                'id' => $this->opportunity->id,
                'title' => $this->opportunity->title,
                'principal' => $this->opportunity->principal ? [
                    'id' => $this->opportunity->principal->id,
                    'name' => $this->opportunity->principal->name,
                ] : null,
            ] : null),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'sales' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'transaction_date' => $this->transaction_date?->toDateString(),
            'total_amount' => (float) $this->total_amount,
            'status' => $this->status,
            'validation_status' => $this->validation_status,
            'validation_label' => ValidationStatus::tryFrom((string) $this->validation_status)?->label(),
            'validation_note' => $this->validation_note,
            'validated_at' => $this->validated_at?->toISOString(),
            'validator' => $this->whenLoaded('validator', fn () => $this->validator ? [
                'id' => $this->validator->id,
                'name' => $this->validator->name,
            ] : null),
            'import_id' => $this->import_id,
            'items' => SalesTransactionItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->whenCounted('items'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
