<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Shared\Authorization\ChecksOrganizationMembership;

class ExpensePolicy
{
    use ChecksOrganizationMembership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('expenses.view', 'web');
    }

    public function view(User $user, Expense $expense): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $expense->organization_id)
            && $user->hasPermissionTo('expenses.view', 'web');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('expenses.create', 'web') && $user->activeMemberships()->exists();
    }

    public function update(User $user, Expense $expense): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $expense->organization_id)
            && $user->hasPermissionTo('expenses.update', 'web');
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->belongsToActiveOrganization($user, (int) $expense->organization_id)
            && $user->hasPermissionTo('expenses.delete', 'web');
    }

    public function receipt(User $user, Expense $expense): bool
    {
        return $this->view($user, $expense);
    }
}
