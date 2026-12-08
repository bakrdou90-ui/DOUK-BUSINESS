<?php

namespace App\Support;

use App\Models\Company;

/**
 * Entreprise active pour la requête en cours (définie par le middleware « company »).
 */
class CurrentCompany
{
    private ?Company $company = null;

    public function set(?Company $company): void
    {
        $this->company = $company;
    }

    public function get(): ?Company
    {
        return $this->company;
    }

    public function id(): ?int
    {
        return $this->company?->id;
    }

    public function check(): bool
    {
        return $this->company !== null;
    }
}
