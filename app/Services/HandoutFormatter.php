<?php

namespace App\Services;

/**
 * Converts the simple notation of a handout into safe HTML:
 * "- " starts a list item, a line of four or more "-" is an LCARS bar and
 * "[image]" is the place of the image.
 */
class HandoutFormatter
{
    /**
     * Convert the text of a handout to HTML. All text is escaped, the image must
     * be safe HTML. Without a tag the image is placed below the text.
     */
    public function toHtml(string $body, ?string $image = null): string
    {
        $body = str_ireplace('[image]', "\n[image]\n", $body);
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $body));

        $blocks = [];
        $paragraph = [];
        $items = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                $this->closeParagraph($blocks, $paragraph);
            } elseif ($line === '[image]') {
                $this->closeParagraph($blocks, $paragraph);
                $this->closeList($blocks, $items);

                if ($image !== null) {
                    $blocks[] = trim($image);
                    $image = null;
                }
            } elseif (preg_match('/^-{4,}$/', $line) === 1) {
                $this->closeParagraph($blocks, $paragraph);
                $this->closeList($blocks, $items);
                $blocks[] = '<hr class="lcars-bar">';
            } elseif (preg_match('/^-\s+(.+)$/', $line, $matches) === 1) {
                $this->closeParagraph($blocks, $paragraph);
                $items[] = '<li>'.e($matches[1]).'</li>';
            } else {
                $this->closeList($blocks, $items);
                $paragraph[] = e($line);
            }
        }

        $this->closeParagraph($blocks, $paragraph);
        $this->closeList($blocks, $items);

        if ($image !== null) {
            $blocks[] = trim($image);
        }

        return implode("\n", $blocks);
    }

    /**
     * Add the collected lines as a paragraph and start a new one.
     *
     * @param  list<string>  $blocks
     * @param  list<string>  $paragraph
     */
    private function closeParagraph(array &$blocks, array &$paragraph): void
    {
        if ($paragraph !== []) {
            $blocks[] = '<p>'.implode("<br />\n", $paragraph).'</p>';
            $paragraph = [];
        }
    }

    /**
     * Add the collected items as a list and start a new one.
     *
     * @param  list<string>  $blocks
     * @param  list<string>  $items
     */
    private function closeList(array &$blocks, array &$items): void
    {
        if ($items !== []) {
            $blocks[] = "<ul class=\"lcars-list\">\n".implode("\n", $items)."\n</ul>";
            $items = [];
        }
    }
}
