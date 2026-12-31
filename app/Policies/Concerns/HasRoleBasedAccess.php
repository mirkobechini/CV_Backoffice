<?php

namespace App\Policies\Concerns;

use App\Models\User;
use App\Support\Permissions;

trait HasRoleBasedAccess
{
    /**
     * Solo chi può gestire i dati (capo/sottocapo) può fare qualsiasi operazione.
     * Gli altri (membri base) possono solo vedere.
     */
    public function before(User $user): ?bool
    {
        if ($user->canEdit(Permissions::forPolicy(static::class))) {
            return true;
        }

        return null; // lascia decidere ai metodi specifici
    }

    public function viewAny(User $user): bool
    {
        return true; // tutti possono vedere le liste
    }

    public function view(User $user, mixed $model): bool
    {
        return true; // tutti possono vedere i dettagli
    }

    public function create(User $user): bool
    {
        return false; // solo admin (gestito da before)
    }

    public function update(User $user, mixed $model): bool
    {
        return false; // solo admin (gestito da before)
    }

    public function delete(User $user, mixed $model): bool
    {
        return false; // solo admin (gestito da before)
    }

    public function restore(User $user, mixed $model): bool
    {
        return false; // solo admin (gestito da before)
    }

    public function forceDelete(User $user, mixed $model): bool
    {
        return false; // solo admin (gestito da before)
    }
}
