<?php

/*
|--------------------------------------------------------------------------
| Permission bundles (F-06)
|--------------------------------------------------------------------------
| Named bundles for the frontend role builder. They map the source document's
| "view only / edit financials / full access" personas onto the existing global
| permission catalog. Roles remain the org-owned, customizable entities.
*/

return [

    'view_only' => [
        'properties.view', 'units.view', 'leases.view',
        'rent_charges.view', 'payments.view',
        'maintenance_requests.view', 'rent_increment_proposals.view',
        'expenses.view', 'reports.view', 'audit.view',
    ],

    'edit_financials' => [
        'properties.view', 'properties.update',
        'units.view', 'units.create', 'units.update',
        'leases.view', 'leases.create', 'leases.update',
        'rent_charges.view', 'payments.view', 'payments.create',
        'maintenance_requests.view', 'maintenance_requests.create',
        'maintenance_requests.update', 'maintenance_requests.assign',
        'rent_increment_proposals.view', 'rent_increment_proposals.review',
        'expenses.view', 'expenses.create', 'expenses.update', 'reports.view', 'reports.export', 'audit.view',
    ],

    'full_access' => [
        'properties.view', 'properties.create', 'properties.update', 'properties.delete',
        'units.view', 'units.create', 'units.update', 'units.delete',
        'leases.view', 'leases.create', 'leases.update', 'leases.terminate',
        'rent_charges.view', 'payments.view', 'payments.create',
        'maintenance_requests.view', 'maintenance_requests.create',
        'maintenance_requests.update', 'maintenance_requests.assign',
        'rent_increment_proposals.view', 'rent_increment_proposals.review',
        'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
        'reports.view', 'reports.export', 'audit.view',
        'roles.view', 'roles.manage',
        'users.view', 'users.invite', 'users.update', 'users.delete',
    ],

];
