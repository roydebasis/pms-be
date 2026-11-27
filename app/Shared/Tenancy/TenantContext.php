<?php

namespace App\Shared\Tenancy;

/**
 * The resolved tenant boundary for the current request or job (AD-15).
 *
 * The connection is always null today. Keeping it in the value object means a
 * future dedicated-database tenant can be selected in one place rather than
 * changing every scope, policy and job.
 */
final readonly class TenantContext
{
    public function __construct(
        public ?int $organizationId = null,
        public ?string $connection = null,
    ) {}

    public static function forOrganization(int $organizationId, ?string $connection = null): self
    {
        return new self($organizationId, $connection);
    }

    public function isResolved(): bool
    {
        return $this->organizationId !== null;
    }

    public function hasConnection(): bool
    {
        return $this->connection !== null;
    }
}
