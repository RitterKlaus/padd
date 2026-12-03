<?php

namespace App\Http\Controllers;

use App\Models\Handout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class HandoutVisibilityController extends Controller
{
    /**
     * List the handout in the briefing on the PADD.
     */
    public function update(Handout $handout): RedirectResponse
    {
        return $this->setVisibility($handout, true, __('Handout is listed on the PADD.'));
    }

    /**
     * Remove the handout from the briefing on the PADD.
     */
    public function destroy(Handout $handout): RedirectResponse
    {
        return $this->setVisibility($handout, false, __('Handout is removed from the PADD list.'));
    }

    /**
     * Change the visibility of the handout on the PADD.
     */
    private function setVisibility(Handout $handout, bool $isVisible, string $message): RedirectResponse
    {
        Gate::authorize('update', $handout);

        $handout->is_visible = $isVisible;
        $handout->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('handouts.index');
    }
}
