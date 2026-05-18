<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;

class GradePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAdminRole('admin', 'teacher', 'super_admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Grade $grade): bool
    {
        $grade->loadMissing('exam');

        return $this->viewAny($user) && $user->canAccessExam($grade->exam);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Grade $grade): bool
    {
        return $this->view($user, $grade);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Grade $grade): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Grade $grade): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Grade $grade): bool
    {
        return false;
    }

    public function gradeEssay(User $user, Grade $grade): bool
    {
        return $this->view($user, $grade) && $user->hasAdminRole('admin', 'teacher', 'super_admin');
    }

    public function publish(User $user, Grade $grade): bool
    {
        return $this->view($user, $grade) && $user->hasAdminRole('admin', 'super_admin');
    }

    public function reset(User $user, Grade $grade): bool
    {
        return $this->view($user, $grade) && $user->hasAdminRole('admin', 'super_admin');
    }
}
