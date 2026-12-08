<?php

namespace App\Http\Resources;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Company */
class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'currency' => $this->currency,
            'city' => $this->city,
            'country' => $this->country,
            'role' => $user->isSuperAdmin() ? 'super_admin' : $user->roleIn($this->resource)?->value,
        ];
    }
}
