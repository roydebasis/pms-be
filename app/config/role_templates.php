<?php

// Default roles provisioned automatically for every new organization
// (see ProvisionDefaultRolesForOrganizationAction). Org admins can edit these
// roles' permissions freely — is_system just protects them from being
// deleted or renamed, since other parts of the app (seeders, onboarding
// flows) assume these names exist.

return [
    'org_admin' => [
        'properties.view', 'properties.create', 'properties.update', 'properties.delete',
        'units.view', 'units.create', 'units.update', 'units.delete',
        'leases.view', 'leases.create', 'leases.update', 'leases.terminate',
        'rent_charges.view',
        'payments.view', 'payments.create',
        'maintenance_requests.view', 'maintenance_requests.create', 'maintenance_requests.update', 'maintenance_requests.assign',
        'rent_increment_proposals.view', 'rent_increment_proposals.review',
        'roles.view', 'roles.manage',
        'users.view', 'users.invite', 'users.update',
    ],
    'property_manager' => [
        'properties.view', 'properties.update',
        'units.view', 'units.create', 'units.update',
        'leases.view', 'leases.create', 'leases.update',
        'rent_charges.view',
        'payments.view', 'payments.create',
        'maintenance_requests.view', 'maintenance_requests.create', 'maintenance_requests.update', 'maintenance_requests.assign',
        'rent_increment_proposals.view', 'rent_increment_proposals.review',
    ],
    'landlord' => [
        'properties.view',
        'units.view',
        'leases.view',
        'rent_charges.view',
        'payments.view',
        'maintenance_requests.view',
        'rent_increment_proposals.view',
    ],
    'tenant' => [
        'leases.view_own',
        'rent_charges.view_own',
        'payments.view_own', 'payments.create_own',
        'maintenance_requests.view_own', 'maintenance_requests.create',
    ],
    'maintenance_staff' => [
        'maintenance_requests.view_assigned', 'maintenance_requests.update_assigned',
    ],
];
