<?php

use App\Enums\LcarsTheme;
use App\Models\Handout;
use App\Models\Starship;
use App\Models\User;
use App\Services\QrCodeGenerator;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->publicPath = sys_get_temp_dir().'/padd-'.uniqid();
    File::ensureDirectoryExists($this->publicPath.'/LCARS');
    File::put($this->publicPath.'/LCARS/classic.html', <<<'HTML'
        <html><head><title>Classic</title><link href="assets/classic.css"></head><body>
        <button onclick="playSoundAndRedirect('audio2', '')">LCARS</button>
        <nav><button onclick="playSoundAndRedirect('audio2', '')" class="nav-1 animation-on">01-57585</button>
        <button onclick="playSoundAndRedirect('audio2', '')" class="nav-2">02-394</button>
        <button onclick="playSoundAndRedirect('audio2', '')" class="nav-3">03-2187</button></nav>
        <main><h1>Hello</h1></main>
        <footer>Content &copy; 2026 *replace this text* <br> LCARS Inspired Website Template</footer>
        <script src="assets/lcars.js"></script></body></html>
        HTML);
    $this->app->usePublicPath($this->publicPath);
    $this->withoutVite();
});

afterEach(function () {
    File::deleteDirectory($this->publicPath);
});

test('guests see the active handout in the template', function () {
    $user = User::factory()->create();
    Handout::factory()->for($user)->create(['title' => 'Hidden title']);
    Handout::factory()->create(['title' => 'Foreign title', 'is_active' => true]);
    Handout::factory()->for($user)->create([
        'title' => 'Geheime Übertragung',
        'body' => "Line 1\nLine 2\r\n\r\nCosts $1 and \\1",
        'is_active' => true,
    ]);

    $this->get(route('padd.show', $user->padd_token))
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta charset="utf-8"><title>Geheime Übertragung</title>', false)
        ->assertSee("<p>Line 1<br />\nLine 2</p>", false)
        ->assertSee('<p>Costs $1 and \\1</p>', false)
        ->assertSee('href="/LCARS/assets/classic.css"', false)
        ->assertSee('src="/LCARS/assets/lcars.js"', false)
        ->assertSee('LCARS Inspired Website Template')
        ->assertDontSee('replace this text')
        ->assertDontSee('Hello')
        ->assertDontSee('Hidden title')
        ->assertDontSee('Foreign title');
});

test('handout content is escaped', function () {
    $handout = Handout::factory()->create([
        'title' => '</title><script>alert(1)</script>',
        'body' => '</main><img src=x onerror=alert(2)>',
        'is_active' => true,
    ]);

    $this->get(route('padd.show', $handout->user->padd_token))
        ->assertOk()
        ->assertDontSee('<script>alert(1)', false)
        ->assertDontSee('<img src=x', false)
        ->assertSee('</main><img src=x onerror=alert(2)>');
});

test('the PADD is on standby without an active handout', function () {
    $handout = Handout::factory()->create();

    $this->get(route('padd.show', $handout->user->padd_token))
        ->assertOk()
        ->assertSee('Standby')
        ->assertDontSee($handout->title);
});

test('unknown tokens are not found', function (string $routeName) {
    $user = User::factory()->create();

    $this->get(route($routeName, 'unknown'))->assertNotFound();
    $this->get(route($routeName, $user->id))->assertNotFound();
})->with(['padd.show', 'padd.version']);

test('a hint is shown when the template cannot be used', function (?string $template) {
    $path = $this->publicPath.'/LCARS/classic.html';
    $template === null ? File::delete($path) : File::put($path, $template);

    $this->get(route('padd.show', User::factory()->create()->padd_token))
        ->assertServiceUnavailable()
        ->assertSee('PADD unavailable');
})->with([
    'missing file' => [null],
    'without main element' => ['<html><head><title>Classic</title></head><body></body></html>'],
]);

test('the version changes whenever the displayed content changes', function () {
    $handout = Handout::factory()->create();
    $other = Handout::factory()->for($handout->user)->create();
    $version = fn (): string => $this->get(route('padd.version', $handout->user->padd_token))
        ->assertOk()
        ->json('version');

    $versions = [$version()];
    $handout->activate();
    $versions[] = $version();
    $handout->update(['body' => 'New text']);
    $versions[] = $version();
    $handout->image_path = 'handouts/image.png';
    $handout->save();
    $versions[] = $version();
    $handout->update(['theme' => LcarsTheme::Voyager]);
    $versions[] = $version();
    $other->activate();
    $versions[] = $version();

    expect(array_unique($versions))->toHaveCount(6)
        ->and($version())->toBe($versions[5]);

    $this->get(route('padd.show', $handout->user->padd_token))->assertSee($versions[5]);
});

test('the dashboard links to the PADD without exposing the token in the user data', function () {
    $user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'password']);
    $user->markEmailAsVerified();

    expect($user->padd_token)->toHaveLength(40);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('paddUrl', route('padd.show', $user->padd_token))
            ->where('paddQrCode', app(QrCodeGenerator::class)->dataUri(route('padd.show', $user->padd_token)))
            ->missing('auth.user.padd_token'));
});

test('each handout is shown in its design', function (LcarsTheme $theme) {
    File::put($this->publicPath.'/LCARS/'.$theme->fileName(), "<html><head><title>x</title></head><body>Design {$theme->value}.<main></main></body></html>");
    $handout = Handout::factory()->create(['theme' => $theme, 'is_active' => true]);

    $this->get(route('padd.show', $handout->user->padd_token))
        ->assertOk()
        ->assertSee("Design {$theme->value}.")
        ->assertSee($handout->title);
})->with(LcarsTheme::cases());

test('standby uses the design of the handout created last', function () {
    File::put($this->publicPath.'/LCARS/voyager.html', '<html><head><title>x</title></head><body>Design voyager<main></main></body></html>');
    $handout = Handout::factory()->create(['theme' => LcarsTheme::Voyager]);

    $this->get(route('padd.show', $handout->user->padd_token))
        ->assertOk()
        ->assertSee('Design voyager')
        ->assertSee('Standby');
});

test('lists and bars are shown on the PADD', function () {
    $handout = Handout::factory()->create(['body' => "Text\n- Item\n----", 'is_active' => true]);

    $this->get(route('padd.show', $handout->user->padd_token))
        ->assertOk()
        ->assertSee("<p>Text</p>\n<ul class=\"lcars-list\">\n<li>Item</li>\n</ul>\n<hr class=\"lcars-bar\">", false);
});

test('the image is placed at its tag', function () {
    $handout = Handout::factory()->create(['title' => 'A "quoted" title', 'body' => "Before\n[image]\nAfter", 'is_active' => true]);
    $handout->image_path = 'handouts/image.png';
    $handout->save();
    $url = route('padd.image', ['user' => $handout->user->padd_token, 'v' => $handout->imageVersion()], absolute: false);

    $this->get(route('padd.show', $handout->user->padd_token))
        ->assertOk()
        ->assertSeeInOrder(['<p>Before</p>', 'src="'.$url.'" alt="A &quot;quoted&quot; title"', '<p>After</p>'], false)
        ->assertDontSee('[image]');
});

test('the first navigation button opens the briefing', function () {
    $user = User::factory()->create();
    $url = route('padd.show', $user->padd_token, absolute: false);

    $this->get(route('padd.show', $user->padd_token))
        ->assertOk()
        ->assertSee("<button onclick=\"playSoundAndRedirect('audio2', &quot;{$url}&quot;)\" class=\"nav-1 animation-off\">Briefing</button>", false)
        ->assertSee("<button onclick=\"playSoundAndRedirect('audio2', '')\" class=\"nav-3\">03-2187</button>", false)
        ->assertDontSee('01-57585');
});

test('the second navigation button lists the starships of the user', function () {
    $user = User::factory()->create();
    $voyager = Starship::factory()->for($user)->create(['name' => 'Voyager', 'is_visible' => true]);
    $defiant = Starship::factory()->for($user)->create(['name' => 'Defiant <NX>', 'is_visible' => true]);
    Starship::factory()->for($user)->create(['name' => 'Hidden ship']);
    Starship::factory()->create(['name' => 'Foreign ship', 'is_visible' => true]);
    $url = fn (Starship $starship): string => route('padd.starship', ['user' => $user->padd_token, 'starship' => $starship], absolute: false);

    $this->get(route('padd.starships', $user->padd_token))
        ->assertOk()
        ->assertSee('<title>Starships</title>', false)
        ->assertSee('class="nav-2 animation-off">Starships</button>', false)
        ->assertSeeInOrder([
            '<div class="buttons">',
            "<button onclick=\"playSoundAndRedirect('audio2', &quot;{$url($defiant)}&quot;)\">Defiant &lt;NX&gt;</button>",
            "<button onclick=\"playSoundAndRedirect('audio2', &quot;{$url($voyager)}&quot;)\">Voyager</button>",
        ], false)
        ->assertDontSee('Hidden ship')
        ->assertDontSee('Foreign ship');
});

test('the starship list shows a hint without starships', function () {
    $this->get(route('padd.starships', User::factory()->create()->padd_token))
        ->assertOk()
        ->assertSee('No starships available.')
        ->assertDontSee('<div class="buttons">', false);
});

test('the details of a starship are shown as LCARS stats', function () {
    $starship = Starship::factory()->create([
        'name' => 'U.S.S. Enterprise', 'space_frame' => 'Constitution',
        'engines' => 10, 'communications' => 7, 'command' => 3, 'medicine' => 0,
        'scale' => 4, 'power' => 12, 'shields' => 9, 'resistance' => 5, 'is_visible' => true,
    ]);

    $this->get(route('padd.starship', ['user' => $starship->user->padd_token, 'starship' => $starship]))
        ->assertOk()
        ->assertSeeInOrder([
            '<h1>U.S.S. Enterprise</h1>',
            '<p class="space-frame">Constitution</p>',
            "<div class=\"lcars-text-bar\">\n<h4>Systems</h4>\n</div>", '<div class="stats">', '<div class="stat stat-high"><span>Engines</span><span>10</span></div>', '<span>Weapons</span>', '<span>Structure</span>', '<div class="stat stat-medium"><span>Communications</span><span>07</span></div>',
            "<div class=\"lcars-text-bar\">\n<h4>Departments</h4>\n</div>", '<div class="stat stat-medium"><span>Command</span><span>03</span></div>', '<div class="stat stat-low"><span>Medicine</span><span>00</span></div>',
            "<div class=\"lcars-text-bar\">\n<h4>Structure</h4>\n</div>", '<div class="stat"><span>Power</span><span>12</span></div>', '<div class="stat"><span>Scale</span><span>04</span></div>', '<div></div>', '<div class="stat"><span>Shields</span><span>09</span></div>', '<div class="stat"><span>Resistance</span><span>05</span></div>', '<div></div>',
        ], false);
});

test('starships of other users are not found on the PADD', function () {
    $starship = Starship::factory()->create(['is_visible' => true]);
    $other = User::factory()->create();

    $this->get(route('padd.starship', ['user' => $other->padd_token, 'starship' => $starship]))->assertNotFound();
    $this->get(route('padd.starship', ['user' => 'unknown', 'starship' => $starship]))->assertNotFound();
    $this->get(route('padd.starships', 'unknown'))->assertNotFound();

    $starship->is_visible = false;
    $starship->save();
    $this->get(route('padd.starship', ['user' => $starship->user->padd_token, 'starship' => $starship]))->assertNotFound();
});

test('every PADD page switches to the briefing when the active handout changes', function () {
    $starship = Starship::factory()->create(['is_visible' => true]);
    $briefingUrl = route('padd.show', $starship->user->padd_token, absolute: false);

    $this->get(route('padd.starship', ['user' => $starship->user->padd_token, 'starship' => $starship]))
        ->assertOk()
        ->assertSee('const briefingUrl = '.json_encode($briefingUrl), false)
        ->assertSee('window.location.href = briefingUrl', false);
});

test('text bar headings are not moved up in browsers that support text-box', function () {
    $this->get(route('padd.show', User::factory()->create()->padd_token))
        ->assertOk()
        ->assertSee('@supports (text-box: trim-both cap alphabetic) { .lcars-text-bar h2, .lcars-text-bar h3, .lcars-text-bar h4, .lcars-text-bar span { position: static; } }', false);
});

test('the value levels use the colors of the design', function () {
    $this->get(route('padd.show', User::factory()->create()->padd_token))
        ->assertOk()
        ->assertSee('.stat.stat-low span { background-color: var(--lilac); } .stat.stat-medium span { background-color: var(--african-violet); } .stat.stat-high span { background-color: var(--almond-creme); }', false);
});
