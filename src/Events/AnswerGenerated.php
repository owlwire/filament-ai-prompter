<?php

namespace Owlwire\FilamentAiPrompter\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Owlwire\FilamentAiPrompter\Context\ContextItem;
use Prism\Prism\ValueObjects\Usage;

/**
 * Dispatched after the assistant answers. Listen to it to log usage or costs.
 */
class AnswerGenerated
{
    use Dispatchable;

    /**
     * @param  array<ContextItem>  $context
     */
    public function __construct(
        public readonly ?Authenticatable $user,
        public readonly string $panel,
        public readonly ?Model $tenant,
        public readonly string $provider,
        public readonly string $model,
        public readonly string $prompt,
        public readonly string $answer,
        public readonly array $context,
        public readonly ?string $scope,
        public readonly ?Usage $usage,
    ) {}
}
