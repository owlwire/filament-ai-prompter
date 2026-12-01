<?php

namespace Owlwire\FilamentAiPrompter\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Owlwire\FilamentAiPrompter\Context\ContextItem;
use Throwable;

/**
 * Dispatched when the AI provider fails to answer.
 */
class AnswerFailed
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
        public readonly array $context,
        public readonly ?string $scope,
        public readonly Throwable $exception,
    ) {}
}
