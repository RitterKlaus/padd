<?php

namespace App\Policies;

use App\Models\Starship;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class StarshipPolicy
{
    /**
     * Determine whether the user can update the starship.
     */
    public function update(User $user, Starship $starship): Response
    {
        return $this->allowOwner($user, $starship);
    }

    /**
     * Determine whether the user can delete the starship.
     */
    public function delete(User $user, Starship $starship): Response
    {
        return $this->allowOwner($user, $starship);
    }

    /**
     * Allow only the owner and hide the starship's existence from everyone else.
     */
    private function allowOwner(User $user, Starship $starship): Response
    {
        return $starship->user()->is($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
