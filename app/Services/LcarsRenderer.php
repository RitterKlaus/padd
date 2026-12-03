<?php

namespace App\Services;

use App\Enums\LcarsTheme;
use App\Enums\StatLevel;
use App\Exceptions\LcarsTemplateException;

/**
 * Fills the separately downloaded LCARS templates in public/LCARS without
 * changing the files. The attribution in their footer must not be removed.
 */
class LcarsRenderer
{
    /**
     * Render the template. The content and script must be safe HTML. The
     * navigation gives buttons like "nav-1" a label and a target; templates
     * without such a button stay unchanged.
     *
     * @param  array<string, array{label: string, url: string}>  $navigation
     *
     * @throws LcarsTemplateException
     */
    public function render(LcarsTheme $theme, string $title, string $content, string $script, array $navigation = []): string
    {
        $fileName = $theme->fileName();
        $path = public_path('LCARS/'.$fileName);

        if (! is_file($path)) {
            throw LcarsTemplateException::missing($fileName);
        }

        $html = (string) file_get_contents($path);

        $html = str_replace(
            ['src="assets/', 'href="assets/'],
            ['src="/LCARS/assets/', 'href="/LCARS/assets/'],
            $html,
        );
        $html = (string) preg_replace('~Content &copy;[^<]*(<br\s*/?>)?~i', '', $html);

        $html = $this->replace('~<title>.*?</title>~is', '<meta charset="utf-8"><title>'.e($title).'</title>'.view('partials.favicons')->render().$this->styles($theme), $html, $fileName);
        $html = $this->replace('~</body>~i', $script.'</body>', $html, $fileName);

        foreach ($navigation as $buttonClass => $button) {
            $html = $this->replaceNavButton($html, $buttonClass, $button['label'], $button['url']);
        }

        return $this->replace('~<main\b[^>]*>.*?</main>~is', '<main style="overflow-wrap: anywhere">'.$content.'</main>', $html, $fileName);
    }

    /**
     * Get the styles added to every template: the colors of the value levels and
     * a fix for Firefox. Firefox has supported "text-box" for some time, but the
     * templates still move text bar headings up for it, which uncovers the bar.
     */
    private function styles(LcarsTheme $theme): string
    {
        $colors = $theme->statColors();
        $rules = [
            '@supports (text-box: trim-both cap alphabetic) { .lcars-text-bar h2, .lcars-text-bar h3, .lcars-text-bar h4, .lcars-text-bar span { position: static; } }',
            '.space-frame { text-align: right; font-size: 1.5rem; }',
            '.stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.5rem 1rem; margin-block: 1rem 2rem; }',
            '.stat { display: flex; gap: 4px; height: 2.25rem; font-size: 1.25rem; font-weight: bold; line-height: 1; text-transform: uppercase; color: black; }',
            '.stat span { display: flex; align-items: center; background-color: var(--button-color, var('.$colors['medium'].')); }',
            '.stat span:first-child { flex: 1; min-width: 0; justify-content: flex-end; overflow: hidden; padding-inline: 1rem 0.5rem; border-radius: 100vmax 0 0 100vmax; white-space: nowrap; }',
            '.stat span:last-child { justify-content: center; min-width: 2.75rem; padding-inline: 0.4rem 0.75rem; border-radius: 0 100vmax 100vmax 0; }',
            '.details { border-collapse: collapse; font-size: 1.25rem; line-height: 1.4; }',
            '.details th, .details td { padding: 0; text-align: left; border: 0; background: none; }',
            '.details th { padding-right: 0.4rem; font-weight: bold; text-transform: uppercase; color: var(--lcars-bar-color, var(--primary-gray)); }',
            '.details td { padding-right: 3rem; color: white; }',
        ];

        foreach ([StatLevel::Low->cssClass() => $colors['low'], StatLevel::Medium->cssClass() => $colors['medium'], StatLevel::High->cssClass() => $colors['high']] as $class => $color) {
            $rules[] = ".stat.{$class} span { background-color: var({$color}); }";
        }

        return '<style>'.implode(' ', $rules).'</style>';
    }

    /**
     * Give the first button with the class a new label and target. It keeps its
     * classes, so the colors of the design stay the same, but it stops blinking.
     */
    private function replaceNavButton(string $html, string $buttonClass, string $label, string $url): string
    {
        $pattern = '~<button\b[^>]*\bclass="('.preg_quote($buttonClass, '~').'(?:\s[^"]*)?)"[^>]*>.*?</button>~is';
        $target = e(json_encode($url, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return preg_replace_callback(
            $pattern,
            fn (array $matches): string => "<button onclick=\"playSoundAndRedirect('audio2', {$target})\" class=\"".$this->withoutAnimation($matches[1]).'">'.e($label).'</button>',
            $html,
            1,
        ) ?? $html;
    }

    /**
     * Replace the class "animation-on" by "animation-off", which all designs
     * use to stop the blinking of a button.
     */
    private function withoutAnimation(string $classes): string
    {
        $classes = array_diff(preg_split('/\s+/', trim($classes)) ?: [], ['animation-on', 'animation-off']);

        return implode(' ', [...$classes, 'animation-off']);
    }

    /**
     * Replace the first match literally, so that "$1" in a handout stays as it is.
     *
     * @throws LcarsTemplateException
     */
    private function replace(string $pattern, string $replacement, string $html, string $fileName): string
    {
        $result = preg_replace_callback($pattern, fn (): string => $replacement, $html, 1, $count);

        if ($result === null || $count !== 1) {
            throw LcarsTemplateException::invalid($fileName);
        }

        return $result;
    }
}
