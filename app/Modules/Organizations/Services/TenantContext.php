<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Models\Organization;

/**
 * Holds the active tenant organization for the current request lifecycle.
 */
class TenantContext
{
    private ?Organization $organization = null;

    public function set(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function get(): ?Organization
    {
        return $this->organization;
    }

    public function id(): ?int
    {
        return $this->organization?->id;
    }

    public function slug(): ?string
    {
        return $this->organization?->slug;
    }

    public function has(): bool
    {
        return $this->organization !== null;
    }
}
