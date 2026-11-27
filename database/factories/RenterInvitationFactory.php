<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Enums\RenterInvitationType;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\RenterInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RenterInvitation>
 */
class RenterInvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();

        return [
            'organization_id' => Organization::factory(),
            'organization_renter_id' => OrganizationRenter::factory(),
            'email' => $email,
            'email_normalized' => mb_strtolower($email),
            'invitation_token_hash' => hash('sha256', Str::random(64)),
            'invitation_type' => RenterInvitationType::NEW_RENTER,
            'status' => InvitationStatus::PENDING,
            'expires_at' => now()->addDays(7),
            'invited_by_user_id' => User::factory(),
            'context' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
