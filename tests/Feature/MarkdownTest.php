<?php

declare(strict_types=1);

use Owlwire\FilamentAiPrompter\Support\Markdown;

it('never shows raw table syntax while an answer is being written', function () {
    $markdown = "Low stock:\n\n| Product | Stock |\n|---|---|\n| Grinder | 4 |\n| Beans | 0 |\n\nReorder both.";

    foreach (range(1, strlen($markdown)) as $length) {
        expect(Markdown::renderPartial(substr($markdown, 0, $length)))->not->toContain('|');
    }

    expect(Markdown::renderPartial($markdown))->toBe(Markdown::render($markdown))->toContain('<table>');
});

it('does not turn the text before a list into a heading', function () {
    expect(Markdown::renderPartial("Two products:\n-"))->toBe("<p>Two products:</p>\n");
});

it('keeps pipes and dashes inside an open code block', function (string $line) {
    expect(Markdown::renderPartial("```\n{$line}"))->toContain($line);
})->with(['| a | b |', '---']);

it('escapes raw html and unsafe links', function () {
    expect(Markdown::renderPartial('<img src=x onerror=alert(1)> [x](javascript:alert(1))'))
        ->not->toContain('<img')
        ->not->toContain('javascript:');
});
