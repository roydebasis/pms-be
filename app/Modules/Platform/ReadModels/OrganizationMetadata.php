<?php

namespace App\Modules\Platform\ReadModels;

use App\Models\Organization;

/**
 * The only organization fields the platform surface may serialize (AD-05).
 */
final readonly class OrganizationMetadata
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $billingEmail,
        public string $subscriptionStatus,
        public ?string $trialEndsAt,
        public ?int $planId,
        public ?string $planName,
    ) {}

    public static function fromOrganization(Organization $organization): self
    {
        return new self(
            id: $organization->id,
            name: $organization->name,
            slug: $organization->slug,
            billingEmail: $organization->billing_email,
            subscriptionStatus: $organization->subscription_status,
            trialEndsAt: $organization->trial_ends_at?->toISOString(),
            planId: $organization->plan_id === null ? null : (int) $organization->plan_id,
            planName: $organization->plan?->name,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'billing_email' => $this->billingEmail,
            'subscription_status' => $this->subscriptionStatus,
            'trial_ends_at' => $this->trialEndsAt,
            'plan_id' => $this->planId,
            'plan_name' => $this->planName,
        ];
    }
}
