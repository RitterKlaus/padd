<?php

namespace App\Http\Controllers;

use App\Http\Requests\StarshipRequest;
use App\Models\Starship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StarshipController extends Controller
{
    /**
     * Show the user's starships.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('starships/Index', [
            'starships' => $request->user()->starships()->orderBy('name')->orderBy('id')->get([...Starship::STATS, 'is_visible']),
        ]);
    }

    /**
     * Show the form for creating a starship.
     */
    public function create(): Response
    {
        return Inertia::render('starships/Create');
    }

    /**
     * Store a new starship.
     */
    public function store(StarshipRequest $request): RedirectResponse
    {
        $request->user()->starships()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Starship created.')]);

        return to_route('starships.index');
    }

    /**
     * Show the form for editing the starship.
     */
    public function edit(Starship $starship): Response
    {
        Gate::authorize('update', $starship);

        return Inertia::render('starships/Edit', [
            'starship' => $starship->only(Starship::STATS),
        ]);
    }

    /**
     * Update the starship.
     */
    public function update(StarshipRequest $request, Starship $starship): RedirectResponse
    {
        Gate::authorize('update', $starship);

        $starship->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Starship updated.')]);

        return to_route('starships.index');
    }

    /**
     * Delete the starship.
     */
    public function destroy(Starship $starship): RedirectResponse
    {
        Gate::authorize('delete', $starship);

        $starship->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Starship deleted.')]);

        return to_route('starships.index');
    }
}
