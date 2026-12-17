<?php

namespace App\Support\Tenancy;

/**
 * Holds the business (tenant) for the current request or job.
 *
 * Fail-closed: when no business is set and platform mode is off,
 * tenant-scoped queries return nothing.
 */
class TenantContext
{
    private ?int $businessId = null;

    private bool $platform = false;

    public function setBusiness(?int $businessId): void
    {
        $this->businessId = $businessId;
        $this->platform = false;
    }

    public function businessId(): ?int
    {
        return $this->businessId;
    }

    public function enablePlatformMode(): void
    {
        $this->businessId = null;
        $this->platform = true;
    }

    public function isPlatform(): bool
    {
        return $this->platform;
    }

    public function clear(): void
    {
        $this->businessId = null;
        $this->platform = false;
    }

    /**
     * Run a callback in platform mode (Super Admin / system jobs only), then restore state.
     */
    public function asPlatform(callable $callback): mixed
    {
        [$id, $platform] = [$this->businessId, $this->platform];
        $this->enablePlatformMode();

        try {
            return $callback();
        } finally {
            [$this->businessId, $this->platform] = [$id, $platform];
        }
    }

    /**
     * Run a callback scoped to one business, then restore state.
     */
    public function forBusiness(int $businessId, callable $callback): mixed
    {
        [$id, $platform] = [$this->businessId, $this->platform];
        $this->setBusiness($businessId);

        try {
            return $callback();
        } finally {
            [$this->businessId, $this->platform] = [$id, $platform];
        }
    }
}
