<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InvitationPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Invitation $invitation): bool
    {
        return true;
    }

    /**
     * Determine whether the user can invite someone to the given role: only to
     * a role the user holds in their Clubhouse, or one below it.
     *
     * @param  array{role?: string|null}  $args
     */
    public function create(User $user, array $args = []): bool
    {
        $role = Role::tryFrom((string) ($args['role'] ?? ''));
        if ($role === null) {
            return false;
        }

        // Roles in the User's current Clubhouse: SetClubhouseId sets the permission team per request
        return $user->getRoleNames()
            ->map(fn (string $name) => Role::tryFrom($name))
            ->filter()
            ->contains(fn (Role $held) => $held->canGrant($role));
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Invitation $invitation): bool
    {
        return $user->hasRole('club-admin') && $invitation->clubhouse_id === $user->clubhouse_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->hasRole('club-admin') && $invitation->clubhouse_id === $user->clubhouse_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Invitation $invitation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Invitation $invitation): bool
    {
        return false;
    }
}
