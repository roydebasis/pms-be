<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Enums\LeaseRenterRole;
use App\Enums\TenancyAccessStatus;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\OrganizationRenter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaseRenter>
 */
class LeaseRenterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lease_id' => Lease::factory(),
            'organization_renter_id' => OrganizationRenter::factory(),
            'renter_role' => LeaseRenterRole::CO_TENANT,
            'invitation_status' => InvitationStatus::ACCEPTED,
            'tenancy_access_status' => TenancyAccessStatus::ACTIVE,
            'effective_from' => now()->startOfMonth(),
            'effective_to' => now()->addYear(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (LeaseRenter $membership): void {
            if ($membership->lease_id !== null) {
                $membership->organization_id = $membership->lease->organization_id;
            }
        })->afterCreating(function (LeaseRenter $membership): void {
            if ($membership->tenant_id === null) {
                $membership->tenant_id = $membership->profile?->tenant_id;
                $membership->save();
            }
        });
    }

    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'renter_role' => LeaseRenterRole::PRIMARY,
        ]);
    }
}
