<?php

namespace App\Actions;

use App\Models\Organization;
use App\Models\Role;

/**
 * Creates the org's own copies of the default roles (org_admin, owner,
 * property_manager, manager, landlord, accountant, tenant, maintenance_staff), each with the
 * permission set defined in config/role_templates.php, and syncs any
 * permissions changed in that config onto existing default roles too — so
 * updating the template later can be re-run safely (idempotent).
 */
class ProvisionDefaultRolesForOrganizationAction
{
    public function execute(Organization $organization): void
    {
        foreach (config('role_templates') as $roleName => $permissions) {
            $role = Role::firstOrCreate(
                ['organization_id' => $organization->id, 'name' => $roleName, 'guard_name' => 'web'],
                ['is_system' => true],
            );

            $role->syncPermissions($permissions);
        }
    }
}
