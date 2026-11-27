<?php

namespace App\Actions;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Provisions a new organization, its owner staff account, membership and the
 * first API token scoped to that organization (DQ-01).
 */
class LandlordRegisterAction
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string, organizations: array<int, array<string, mixed>>, active_organization_id: int}
     */
    public function execute(array $data): array
    {
        $organization = Organization::create([
            'name' => $data['organization_name'],
            'billing_email' => $data['billing_email'],
            'trial_ends_at' => Carbon::now()->addDays($data['trial_days'] ?? 15),
        ]);

        $user = User::create([
            'organization_id' => $organization->id,
            'name' => $data['owner_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'],
        ]);

        OrganizationMembership::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $newToken = $user->createToken('api-token');
        $newToken->accessToken->active_organization_id = $organization->id;
        $newToken->accessToken->save();

        return [
            'user' => $user,
            'token' => $newToken->plainTextToken,
            'organizations' => $user->organizations()
                ->get(['organizations.id', 'organizations.name', 'organizations.slug'])
                ->toArray(),
            'active_organization_id' => $organization->id,
        ];
    }
}
