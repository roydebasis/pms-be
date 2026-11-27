<?php

namespace App\Actions;

use App\Models\Organization;

class CreateOrganizationAction
{
    public function execute(array $data): Organization
    {
        return Organization::create($data);
    }
}
