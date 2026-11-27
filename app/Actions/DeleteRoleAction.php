<?php

namespace App\Actions;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteRoleAction
{
    public function execute(Role $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'Default roles can\'t be deleted, only have their permissions changed.',
            ]);
        }

        $stillAssigned = DB::table('model_has_roles')->where('role_id', $role->id)->exists();

        if ($stillAssigned) {
            throw ValidationException::withMessages([
                'role' => 'This role is still assigned to one or more users — reassign them first.',
            ]);
        }

        $role->delete();
    }
}
