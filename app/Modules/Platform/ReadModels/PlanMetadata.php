<?php

namespace App\Modules\Platform\ReadModels;

use App\Models\Plan;

final readonly class PlanMetadata
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public string $amount,
        public string $currency,
        public string $billingInterval,
        public int $trialDays,
        public bool $isActive,
    ) {}

    public static function fromPlan(Plan $plan): self
    {
        return new self(
            id: $plan->id,
            name: $plan->name,
            slug: $plan->slug,
            amount: (string) $plan->amount,
            currency: $plan->currency,
            billingInterval: $plan->billing_interval,
            trialDays: (int) $plan->trial_days,
            isActive: (bool) $plan->is_active,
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
            'amount' => $this->amount,
            'currency' => $this->currency,
            'billing_interval' => $this->billingInterval,
            'trial_days' => $this->trialDays,
            'is_active' => $this->isActive,
        ];
    }
}
