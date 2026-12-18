<?php

declare(strict_types=1);

namespace Owlwire\FilamentAiPrompter\Support;

use Illuminate\Support\Str;

/**
 * Renders the assistant's answers. Raw HTML is always escaped.
 */
final class Markdown
{
    public static function render(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }

    /**
     * Renders an answer that is still being written, leaving out an ending
     * that can't be told apart from plain text (or a heading) yet.
     */
    public static function renderPartial(string $markdown): string
    {
        return self::render(self::withoutAmbiguousEnding($markdown));
    }

    private static function withoutAmbiguousEnding(string $markdown): string
    {
        // Inside an open code block everything is literal.
        if (preg_match_all('/^ {0,3}(```|~~~)/m', $markdown) % 2 === 1) {
            return $markdown;
        }

        $lines = explode("\n", $markdown);
        $lastLine = (string) end($lines);

        // "Text\n-" is a heading until the list item's text arrives, and a lone
        // "|" below a table is a paragraph until its first cell does.
        $lastLineIsAmbiguous = preg_match('/^\s*(-+|=+|\|)\s*$/', $lastLine) === 1;
        $lastLineIsComplete = $lastLine === '' || $lastLineIsAmbiguous;

        if ($lastLineIsComplete) {
            array_pop($lines);
        }

        $rows = 0;

        foreach (array_reverse($lines) as $line) {
            if (! str_starts_with(ltrim($line), '|')) {
                break;
            }

            $rows++;
        }

        // A table needs its header and the whole "|---|---|" line below it.
        $isPendingTable = $rows === 1 || ($rows === 2 && ! $lastLineIsComplete);

        if ($isPendingTable) {
            $lines = array_slice($lines, 0, -$rows);
        }

        return $isPendingTable || $lastLineIsAmbiguous ? implode("\n", $lines) : $markdown;
    }
}
