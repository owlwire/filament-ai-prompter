<?php

namespace Owlwire\FilamentAiPrompter\Context;

use Illuminate\Contracts\Support\Arrayable;

/**
 * A single piece of context the user can attach to a prompt (e.g. "@Customer: John Doe").
 *
 * @implements Arrayable<string, string|null>
 */
final readonly class ContextItem implements Arrayable
{
    public function __construct(
        public string $provider,
        public string $id,
        public string $label,
        public ?string $description = null,
    ) {}

    /**
     * @param  array{provider: string, id: string, label: string, description?: string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            provider: (string) $data['provider'],
            id: (string) $data['id'],
            label: (string) $data['label'],
            description: $data['description'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'id' => $this->id,
            'label' => $this->label,
            'description' => $this->description,
        ];
    }
}
