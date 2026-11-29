<?php

namespace App\Http\Controllers;

use App\Enums\LcarsTheme;
use App\Exceptions\LcarsTemplateException;
use App\Models\Handout;
use App\Models\Starship;
use App\Models\User;
use App\Services\HandoutFormatter;
use App\Services\LcarsRenderer;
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
     * Show the user's active handout in the LCARS design.
     */
    public function show(User $user, HandoutFormatter $formatter): Response
    {
        $handout = $user->activeHandout();

        return $this->page($user, $handout->title ?? 'PADD', view('padd.content', [
            'handout' => $handout,
            'body' => $formatter->toHtml($handout->body ?? '', $this->imageHtml($user, $handout)),
        ])->render());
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
                'Structure' => [['power', 'scale'], ['shields', 'resistance']],
            ],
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
     * Render a page of the PADD in the design of the active handout. When the
     * active handout changes, every page switches to the briefing.
     */
    private function page(User $user, string $title, string $content): Response
    {
        $briefingUrl = route('padd.show', $user->padd_token, absolute: false);

        try {
            $html = $this->renderer->render(
                $this->themeOf($user),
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
     * Get the image element of the handout as safe HTML.
     */
    private function imageHtml(User $user, ?Handout $handout): ?string
    {
        if ($handout?->image_path === null) {
            return null;
        }

        $url = route('padd.image', ['user' => $user->padd_token, 'v' => $handout->imageVersion()], absolute: false);

        return view('padd.image', ['url' => $url, 'title' => $handout->title])->render();
    }

    /**
     * Calculate a hash that changes whenever the active handout or the design changes.
     */
    private function versionOf(User $user): string
    {
        $handout = $user->activeHandout();

        return hash('sha256', serialize([$this->themeOf($user)->value, $handout?->id, $handout?->title, $handout?->body, $handout?->image_path]));
    }
}
