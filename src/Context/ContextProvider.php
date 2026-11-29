<?php

namespace Owlwire\FilamentAiPrompter\Context;

/**
 * A source of context that can be mentioned with "@" in the prompt.
 *
 * Implement this interface to expose any data (records, documents, external
 * APIs, ...) to the assistant. Always enforce authorization in search() and
 * resolve(): whatever resolve() returns is sent to the AI provider.
 */
interface ContextProvider
{
    /**
     * Unique, URL-safe key, e.g. "customer".
     */
    public function getKey(): string;

    /**
     * Human readable label, e.g. "Customer".
     */
    public function getLabel(): string;

    /**
     * Whether the current user may use this provider at all.
     */
    public function isAvailable(): bool;

    /**
     * @return array<ContextItem>
     */
    public function search(string $query, int $limit = 5): array;

    /**
     * Finds a single item by id, or null when it doesn't exist or the user
     * isn't allowed to see it.
     */
    public function find(string $id): ?ContextItem;

    /**
     * Returns the text sent to the model for the given item, or null when the
     * item doesn't exist or the user isn't allowed to see it.
     */
    public function resolve(string $id): ?string;

    /**
     * Optional overview used when this provider is selected as the prompt scope
     * (e.g. totals and a sample of recent records). Return null to disable.
     */
    public function describeScope(int $limit): ?string;
}
