<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * The full global permission catalog — every permission any role in any
     * org could ever be assigned. This list is owned by the codebase (each
     * entry should correspond to a real `$user->can('...')` check
     * somewhere), not something orgs can add to themselves.
     */
    public const PERMISSIONS = [
        'properties.view', 'properties.create', 'properties.update', 'properties.delete',
        'units.view', 'units.create', 'units.update', 'units.delete',
        'leases.view', 'leases.view_own', 'leases.create', 'leases.update', 'leases.terminate',
        'rent_charges.view', 'rent_charges.view_own',
        'payments.view', 'payments.view_own', 'payments.create', 'payments.create_own',
        'maintenance_requests.view', 'maintenance_requests.view_own', 'maintenance_requests.view_assigned',
        'maintenance_requests.create', 'maintenance_requests.update', 'maintenance_requests.update_assigned',
        'maintenance_requests.assign',
        'rent_increment_proposals.view', 'rent_increment_proposals.review',
        'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
        'reports.view', 'reports.export', 'audit.view',
        'roles.view', 'roles.manage',
        'users.view', 'users.invite', 'users.update', 'users.delete',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }
}
