<?php

// Default roles provisioned automatically for every new organization
// (see ProvisionDefaultRolesForOrganizationAction). Org admins can edit these
// roles' permissions freely — is_system protects them from being deleted or
// renamed, since other parts of the app (seeders, onboarding flows) assume
// these names exist.
//
// The owner/manager/accountant personas from the source document map to the
// permission bundles in config/permission_bundles.php (F-06).

$bundles = require __DIR__.'/permission_bundles.php';
$viewOnly = $bundles['view_only'];
$editFinancials = $bundles['edit_financials'];
$fullAccess = $bundles['full_access'];

return [
    'org_admin' => $fullAccess,
    'owner' => $fullAccess,
    'property_manager' => $editFinancials,
    'manager' => $editFinancials,
    'landlord' => $viewOnly,
    'accountant' => $viewOnly,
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
