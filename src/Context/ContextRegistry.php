<?php

namespace Owlwire\FilamentAiPrompter\Context;

/**
 * Holds the context providers available for the current panel.
 */
class ContextRegistry
{
    /**
     * @var array<string, ContextProvider>
     */
    protected array $providers = [];

    /**
     * @param  iterable<ContextProvider>  $providers
     */
    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $this->register($provider);
        }
    }

    public function register(ContextProvider $provider): static
    {
        $this->providers[$provider->getKey()] = $provider;

        return $this;
    }

    /**
     * Providers the current user is allowed to use.
     *
     * @return array<string, ContextProvider>
     */
    public function available(): array
    {
        return array_filter($this->providers, fn (ContextProvider $provider): bool => $provider->isAvailable());
    }

    public function get(string $key): ?ContextProvider
    {
        $provider = $this->providers[$key] ?? null;

        return $provider?->isAvailable() ? $provider : null;
    }

    /**
     * Searches all available providers. A query like "customer:john" restricts
     * the search to a single provider.
     *
     * @return array<ContextItem>
     */
    public function search(string $query, int $limit = 8): array
    {
        $providers = $this->available();

        if (str_contains($query, ':')) {
            [$key, $rest] = explode(':', $query, 2);

            if (isset($providers[$key])) {
                return $providers[$key]->search($rest, $limit);
            }
        }

        $perProvider = max(2, (int) ceil($limit / max(1, count($providers))));

        $results = [];

        foreach ($providers as $provider) {
            array_push($results, ...$provider->search($query, $perProvider));
        }

        return array_slice($results, 0, $limit);
    }

    public function resolve(ContextItem $item): ?string
    {
        return $this->get($item->provider)?->resolve($item->id);
    }
}
