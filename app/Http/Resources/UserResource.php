<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->whenLoaded('role', fn () => [
                'id' => $this->role->id,
                'name' => $this->role->name,
                'description' => $this->role->description,
            ]),
            'status' => $this->status,
            'gender' => $this->gender,
            'phone' => $this->phone,
            'position' => $this->position,
            'address' => $this->address,
            'bio' => $this->bio,
            'avatar' => $this->avatar,
            'avatar_upload' => $this->avatar_upload,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
