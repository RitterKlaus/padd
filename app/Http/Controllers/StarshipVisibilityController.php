<?php

namespace App\Http\Controllers;

use App\Models\Starship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class StarshipVisibilityController extends Controller
{
    /**
     * List the starship on the PADD.
     */
    public function update(Starship $starship): RedirectResponse
    {
        return $this->setVisibility($starship, true, __('Starship is listed on the PADD.'));
    }

    /**
     * Remove the starship from the list on the PADD.
     */
    public function destroy(Starship $starship): RedirectResponse
    {
        return $this->setVisibility($starship, false, __('Starship is hidden from the PADD.'));
    }

    /**
     * Change the visibility of the starship on the PADD.
     */
    private function setVisibility(Starship $starship, bool $isVisible, string $message): RedirectResponse
    {
        Gate::authorize('update', $starship);

        $starship->is_visible = $isVisible;
        $starship->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('starships.index');
    }
}
