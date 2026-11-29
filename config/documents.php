<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Document types (F-33)
    |--------------------------------------------------------------------------
    | Legacy types keep their original order and labels for contract stability.
    | `visibility` decides whether a renter may list/download the document:
    | `shared` is visible, `staff_only` never leaves the staff surface.
    |
    */

    'types' => [
        'lease' => ['label' => 'Lease document', 'visibility' => 'shared'],
        'tenant' => ['label' => 'Tenant document', 'visibility' => 'shared'],
        'property' => ['label' => 'Property document', 'visibility' => 'shared'],
        'agreement' => ['label' => 'Signed lease agreement', 'visibility' => 'shared'],
        'agreement_addendum' => ['label' => 'Lease addendum', 'visibility' => 'shared'],
        'income_proof' => ['label' => 'Proof of income', 'visibility' => 'staff_only'],
        'employment_proof' => ['label' => 'Employment or offer letter', 'visibility' => 'staff_only'],
        'rental_history' => ['label' => 'Rental history', 'visibility' => 'staff_only'],
        'insurance' => ['label' => "Renter's insurance", 'visibility' => 'shared'],
        'move_in_funds' => ['label' => 'Move-in funds proof', 'visibility' => 'staff_only'],
        'pet_addendum' => ['label' => 'Pet addendum', 'visibility' => 'shared'],
        'other' => ['label' => 'Other', 'visibility' => 'shared'],
    ],

    /*
    | Advisory checklist only (AD-19): missing types are reported but never
    | block a lease from becoming active.
    |
    */

    'required_types' => [
        'agreement', 'income_proof', 'employment_proof', 'insurance', 'move_in_funds',
    ],

    'mimes' => 'pdf,jpg,jpeg,png',

    'max_kilobytes' => 10240,

    'signed_url_ttl_minutes' => 10,

];
