<?php

namespace App\Http\Controllers;

use App\Enums\LcarsTheme;
use App\Exceptions\LcarsTemplateException;
use App\Models\Handout;
use App\Models\Starship;
use App\Models\User;
use App\Services\HandoutFormatter;
use App\Services\LcarsRenderer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaddController extends Controller
{
    private const HEADERS = [
        'Cache-Control' => 'no-store',
        'Referrer-Policy' => 'no-referrer',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

    public function __construct(private LcarsRenderer $renderer) {}

    /**
     * Show the briefing: the active handout, otherwise the only listed handout
     * or a button for each listed handout.
     */
    public function show(User $user, HandoutFormatter $formatter): Response
    {
        $handouts = $this->briefingHandouts($user);

        if ($handouts->count() === 1) {
            return $this->handoutPage($user, $handouts->sole(), $formatter);
        }

        if ($handouts->isEmpty()) {
            return $this->page($user, 'PADD', view('padd.content', ['handout' => null, 'body' => ''])->render());
        }

        return $this->page($user, 'Briefing', view('padd.handouts', [
            'handouts' => $handouts->map(fn (Handout $handout): array => [
                'title' => $handout->title,
                'url' => route('padd.handout', ['user' => $user->padd_token, 'handout' => $handout], absolute: false),
            ]),
        ])->render());
    }

    /**
     * Show a listed or the active handout of the user.
     */
    public function handout(User $user, Handout $handout, HandoutFormatter $formatter): Response
    {
        abort_unless($handout->is_visible || $handout->is_active, 404);

        return $this->handoutPage($user, $handout, $formatter);
    }

    /**
     * Show a button for each listed starship of the user.
     */
    public function starships(User $user): Response
    {
        $starships = $user->starships()->where('is_visible', true)->orderBy('name')->orderBy('id')->get(['id', 'name']);

        return $this->page($user, 'Starships', view('padd.starships', [
            'starships' => $starships->map(fn (Starship $starship): array => [
                'name' => $starship->name,
                'url' => route('padd.starship', ['user' => $user->padd_token, 'starship' => $starship], absolute: false),
            ]),
        ])->render());
    }

    /**
     * Show the stats of a listed starship of the user.
     */
    public function starship(User $user, Starship $starship): Response
    {
        abort_unless($starship->is_visible, 404);

        return $this->page($user, $starship->name, view('padd.starship', [
            'starship' => $starship,
            'groups' => [
                'Systems' => array_chunk(Starship::SYSTEMS, 3),
                'Departments' => array_chunk(Starship::DEPARTMENTS, 3),
            ],
            'details' => [['power', 'scale'], ['shields', 'resistance']],
        ])->render());
    }

    /**
     * Show the image of the user's active handout.
     */
    public function image(User $user): StreamedResponse
    {
        $handout = $user->activeHandout();

        abort_if($handout === null, 404);

        return $handout->imageResponse(self::HEADERS);
    }

    /**
     * Show the image of a listed or the active handout of the user.
     */
    public function handoutImage(User $user, Handout $handout): StreamedResponse
    {
        abort_unless($handout->is_visible || $handout->is_active, 404);

        return $handout->imageResponse(self::HEADERS);
    }

    /**
     * Get the version of the displayed content, so that the PADD notices changes.
     */
    public function version(User $user): JsonResponse
    {
        return response()->json(
            ['version' => $this->versionOf($user)],
            headers: self::HEADERS,
        );
    }

    /**
     * Render a page of the PADD in the given design or that of the active handout.
     * When the briefing changes, every page switches to it.
     */
    private function page(User $user, string $title, string $content, ?LcarsTheme $theme = null): Response
    {
        $briefingUrl = route('padd.show', $user->padd_token, absolute: false);

        try {
            $html = $this->renderer->render(
                $theme ?? $this->themeOf($user),
                $title,
                $content,
                view('padd.poll', [
                    'versionUrl' => route('padd.version', $user->padd_token, absolute: false),
                    'version' => $this->versionOf($user),
                    'briefingUrl' => $briefingUrl,
                ])->render(),
                [
                    'nav-1' => ['label' => 'Briefing', 'url' => $briefingUrl],
                    'nav-2' => ['label' => 'Starships', 'url' => route('padd.starships', $user->padd_token, absolute: false)],
                ],
            );
        } catch (LcarsTemplateException $exception) {
            report($exception);

            return response()->view('padd.unavailable', [], 503, self::HEADERS);
        }

        return response($html, 200, self::HEADERS);
    }

    /**
     * Get the design of the active handout, or of the handout created last.
     */
    private function themeOf(User $user): LcarsTheme
    {
        return $user->activeHandout()->theme ?? $user->latestTheme();
    }

    /**
     * Render a handout in its design.
     */
    private function handoutPage(User $user, Handout $handout, HandoutFormatter $formatter): Response
    {
        return $this->page($user, $handout->title, view('padd.content', [
            'handout' => $handout,
            'body' => $formatter->toHtml($handout->body, $this->imageHtml($user, $handout)),
        ])->render(), $handout->theme);
    }

    /**
     * Get the handouts of the briefing: the active one, otherwise the listed ones.
     *
     * @return Collection<int, Handout>
     */
    private function briefingHandouts(User $user): Collection
    {
        $handout = $user->activeHandout();

        if ($handout !== null) {
            return new Collection([$handout]);
        }

        return $user->handouts()->where('is_visible', true)->oldest('id')->get();
    }

    /**
     * Get the image element of the handout as safe HTML.
     */
    private function imageHtml(User $user, Handout $handout): ?string
    {
        if ($handout->image_path === null) {
            return null;
        }

        $url = route('padd.handout.image', ['user' => $user->padd_token, 'handout' => $handout, 'v' => $handout->imageVersion()], absolute: false);

        return view('padd.image', ['url' => $url, 'title' => $handout->title])->render();
    }

    /**
     * Calculate a hash that changes whenever the briefing or the design changes.
     */
    private function versionOf(User $user): string
    {
        return hash('sha256', serialize([
            $this->themeOf($user)->value,
            $this->briefingHandouts($user)
                ->map(fn (Handout $handout): array => [$handout->id, $handout->is_active, $handout->title, $handout->body, $handout->theme->value, $handout->image_path])
                ->all(),
        ]));
    }
}
