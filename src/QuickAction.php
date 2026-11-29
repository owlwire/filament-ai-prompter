<?php

namespace Owlwire\FilamentAiPrompter;

use Closure;
use Filament\Support\Concerns\EvaluatesClosures;

/**
 * A shortcut button shown under the prompt, e.g. "Summarise today's orders".
 */
class QuickAction
{
    use EvaluatesClosures;

    protected string|Closure|null $label = null;

    protected string|Closure|null $icon = null;

    protected string|Closure|null $prompt = null;

    protected ?string $scope = null;

    protected bool|Closure $isVisible = true;

    final public function __construct(protected string $name) {}

    public static function make(string $name): static
    {
        return app(static::class, ['name' => $name]);
    }

    public function label(string|Closure|null $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * The prompt sent when the action is clicked.
     */
    public function prompt(string|Closure $prompt): static
    {
        $this->prompt = $prompt;

        return $this;
    }

    /**
     * Context provider key to use as scope, e.g. "order".
     */
    public function scope(?string $scope): static
    {
        $this->scope = $scope;

        return $this;
    }

    public function visible(bool|Closure $condition = true): static
    {
        $this->isVisible = $condition;

        return $this;
    }

    public function hidden(bool|Closure $condition = true): static
    {
        $this->isVisible = fn (): bool => ! $this->evaluate($condition);

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return (string) ($this->evaluate($this->label) ?? str($this->name)->headline());
    }

    public function getIcon(): ?string
    {
        return $this->evaluate($this->icon);
    }

    public function getPrompt(): string
    {
        return (string) ($this->evaluate($this->prompt) ?? $this->getLabel());
    }

    public function getScope(): ?string
    {
        return $this->scope;
    }

    public function isVisible(): bool
    {
        return (bool) $this->evaluate($this->isVisible);
    }
}
