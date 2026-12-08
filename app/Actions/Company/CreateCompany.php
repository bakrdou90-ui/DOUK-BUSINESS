<?php

namespace App\Actions\Company;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateCompany
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $creator, ?string $ownerEmail = null): Company
    {
        return DB::transaction(function () use ($data, $creator, $ownerEmail) {
            $company = new Company($data);
            $company->created_by = $creator->id;
            $company->save(); // crée aussi le dépôt principal (Company::booted)

            if ($ownerEmail) {
                $company->addMember(User::where('email', $ownerEmail)->firstOrFail(), CompanyRole::Owner);
            }

            return $company;
        });
    }
}
