<?php

namespace Owlwire\FilamentAiPrompter\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Owlwire\FilamentAiPrompter\AiPrompterPlugin;
use Owlwire\FilamentAiPrompter\Context\ContextItem;
use Owlwire\FilamentAiPrompter\Pages\AiAssistant;
use Owlwire\FilamentAiPrompter\Support\Assistant;
use Throwable;

class Prompter extends Component
{
    public string $prompt = '';

    public ?string $scope = null;

    public string $mode = 'ask';

    /**
     * @var array<int, array{role: string, content: string, context?: array<int, string>, failed?: bool}>
     */
    #[Locked]
    public array $messages = [];

    /**
     * Context items attached to the conversation ("@" mentions). They stay
     * attached for follow-up questions until removed.
     *
     * @var array<int, array{provider: string, id: string, label: string, description: string|null}>
     */
    #[Locked]
    public array $context = [];

    #[Locked]
    public ?string $pendingPrompt = null;

    public function mount(): void
    {
        abort_unless($this->plugin()->isAuthorized(), 403);
    }

    public function plugin(): AiPrompterPlugin
    {
        return AiAssistant::plugin();
    }

    /**
     * Step 1: store the user's message and render it immediately.
     */
    public function send(): void
    {
        abort_unless($this->plugin()->isAuthorized(), 403);

        $prompt = trim($this->prompt);

        if ($prompt === '' || $this->pendingPrompt !== null) {
            return;
        }

        $this->messages[] = [
            'role' => 'user',
            'content' => $prompt,
            'context' => array_column($this->context, 'label'),
        ];

        $this->prompt = '';
        $this->pendingPrompt = $prompt;

        // Step 2 runs in a separate request so the user message renders first.
        $this->js('$wire.generate()');
    }

    /**
     * Step 2: stream the answer from the AI provider.
     */
    public function generate(): void
    {
        abort_unless($this->plugin()->isAuthorized(), 403);

        if ($this->pendingPrompt === null) {
            return;
        }

        $prompt = $this->pendingPrompt;
        $history = array_slice($this->messages, 0, -1);

        try {
            $answer = '';

            foreach ($this->assistant()->stream($prompt, $this->history($history), $this->contextItems(), $this->scope) as $chunk) {
                $answer .= $chunk;

                $this->stream(content: e($chunk), name: 'answer');
            }

            $this->messages[] = ['role' => 'assistant', 'content' => $answer];
        } catch (Throwable $exception) {
            report($exception);

            $this->messages[array_key_last($this->messages)]['failed'] = true;

            Notification::make()
                ->danger()
                ->title(__('filament-ai-prompter::prompter.errors.failed'))
                ->body(config('app.debug') ? $exception->getMessage() : null)
                ->send();
        } finally {
            $this->pendingPrompt = null;
        }
    }

    public function runQuickAction(string $name): void
    {
        $action = $this->plugin()->getQuickActions()[$name] ?? null;

        if (! $action) {
            return;
        }

        if ($action->getScope() !== null) {
            $this->scope = $action->getScope();
        }

        $this->prompt = $action->getPrompt();

        $this->send();
    }

    /**
     * Used by the "@" autocomplete.
     *
     * @return array<int, array{provider: string, id: string, label: string, description: string|null}>
     */
    #[Renderless]
    public function searchContext(string $query): array
    {
        abort_unless($this->plugin()->isAuthorized(), 403);

        return array_map(
            fn (ContextItem $item): array => $item->toArray(),
            $this->plugin()->getContextRegistry()->search($query),
        );
    }

    public function addContext(string $provider, string $id): void
    {
        abort_unless($this->plugin()->isAuthorized(), 403);

        if (collect($this->context)->contains(fn (array $item): bool => $item['provider'] === $provider && $item['id'] === $id)) {
            return;
        }

        // Re-resolve server side: never trust what the browser sends.
        $match = $this->plugin()->getContextRegistry()->get($provider)?->find($id);

        if (! $match) {
            return;
        }

        $this->context[] = $match->toArray();
    }

    public function removeContext(int $index): void
    {
        unset($this->context[$index]);

        $this->context = array_values($this->context);
    }

    public function newConversation(): void
    {
        $this->reset('messages', 'context', 'prompt', 'pendingPrompt');
    }

    /**
     * @return array<string, string>
     */
    public function getScopeOptions(): array
    {
        return collect($this->plugin()->getContextRegistry()->available())
            ->mapWithKeys(fn ($provider, string $key): array => [$key => $provider->getLabel()])
            ->all();
    }

    protected function assistant(): Assistant
    {
        return new Assistant($this->plugin());
    }

    /**
     * @param  array<int, array{role: string, content: string, failed?: bool}>  $messages
     * @return array<int, array{role: string, content: string}>
     */
    protected function history(array $messages): array
    {
        return collect($messages)
            ->reject(fn (array $message): bool => $message['failed'] ?? false)
            ->map(fn (array $message): array => ['role' => $message['role'], 'content' => $message['content']])
            ->values()
            ->all();
    }

    /**
     * @return array<ContextItem>
     */
    protected function contextItems(): array
    {
        return array_map(fn (array $item): ContextItem => ContextItem::fromArray($item), $this->context);
    }

    public function render(): View
    {
        return view('filament-ai-prompter::livewire.prompter', [
            'plugin' => $this->plugin(),
        ]);
    }
}
