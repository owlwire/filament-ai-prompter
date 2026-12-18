<?php

namespace Owlwire\FilamentAiPrompter\Livewire;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Owlwire\FilamentAiPrompter\AiPrompterPlugin;
use Owlwire\FilamentAiPrompter\Context\ContextItem;
use Owlwire\FilamentAiPrompter\Events\AnswerFailed;
use Owlwire\FilamentAiPrompter\Events\AnswerGenerated;
use Owlwire\FilamentAiPrompter\Pages\AiAssistant;
use Owlwire\FilamentAiPrompter\Support\Assistant;
use Owlwire\FilamentAiPrompter\Support\Markdown;
use Prism\Prism\ValueObjects\Usage;
use Throwable;

class Prompter extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public string $prompt = '';

    public ?string $scope = null;

    public string $mode = 'ask';

    /**
     * @var array<int, array{role: string, content: string, context?: array<int, string>, failed?: bool, truncated?: bool, tools?: array<int, string>}>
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

    public const RESTORE_EVENT = 'owlwire-ai-prompter::restore-conversation';

    public const UNDO_SECONDS = 8;

    /**
     * Each update sends the whole answer so far, so they are spaced out.
     */
    protected const STREAM_INTERVAL_SECONDS = 0.08;

    public function mount(): void
    {
        abort_unless($this->plugin()->isAuthorized(), 403);

        $this->restoreState($this->loadState());

        $this->markInterruptedPrompt();
    }

    /**
     * Load the conversation shown when the page opens. Override to load it
     * from somewhere else.
     *
     * @return array<string, mixed>
     */
    protected function loadState(): array
    {
        return (array) session()->get($this->sessionKey(), []);
    }

    protected function markInterruptedPrompt(): void
    {
        // A reload while the assistant was answering leaves an unanswered prompt.
        $last = end($this->messages);

        if ($last && $last['role'] === 'user' && ! ($last['failed'] ?? false)) {
            $this->messages[array_key_last($this->messages)]['failed'] = true;
        }
    }

    /**
     * Keep the conversation in the session after every request, so it survives
     * reloads and navigating around the panel.
     */
    public function dehydrate(): void
    {
        $this->persist();
    }

    /**
     * Store the current conversation. Override to persist elsewhere.
     */
    protected function persist(): void
    {
        session()->put($this->sessionKey(), $this->getState());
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

        // The prompt stays in the box when it's refused, so nothing is lost.
        if (! $this->beforeSend($prompt)) {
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
            $streamedAt = 0.0;
            $assistant = $this->assistant()->onToolCall(function (string $name, array $arguments): void {
                $this->stream(to: 'activity', content: e($this->describeToolCall($name, $arguments)), replace: true);
            });

            foreach ($assistant->stream($prompt, $this->history($history), $this->contextItems(), $this->scope) as $chunk) {
                $answer .= $chunk;

                if (microtime(true) - $streamedAt >= self::STREAM_INTERVAL_SECONDS) {
                    $this->streamAnswer($answer);
                    $streamedAt = microtime(true);
                }
            }

            $this->streamAnswer($answer);

            $toolCalls = $assistant->getToolCalls();

            $this->messages[] = array_filter([
                'role' => 'assistant',
                'content' => $answer,
                'truncated' => $assistant->wasTruncated() ?: null,
                'tools' => array_values(array_unique(array_map(
                    fn (array $call): string => $this->toolLabel($call['name']),
                    $toolCalls,
                ))) ?: null,
            ], fn (mixed $value): bool => $value !== null);
            $usage = $assistant->getUsage();
        } catch (Throwable $exception) {
            report($exception);

            $this->messages[array_key_last($this->messages)]['failed'] = true;

            Notification::make()
                ->danger()
                ->title(__('filament-ai-prompter::prompter.errors.failed'))
                ->body(config('app.debug') ? $exception->getMessage() : null)
                ->send();

            $this->afterFailure($prompt, $exception);

            return;
        } finally {
            $this->pendingPrompt = null;
        }

        // Outside the try block: a failing listener must not mark the answer as failed.
        $this->afterAnswer($prompt, $answer, $usage, $toolCalls);
    }

    protected function streamAnswer(string $answer): void
    {
        $this->stream(to: 'answer', content: Markdown::renderPartial($answer), replace: true);
    }

    /**
     * Runs before a prompt is accepted. Return false to refuse it, for
     * example when a usage limit is reached (and tell the user why).
     */
    protected function beforeSend(string $prompt): bool
    {
        return true;
    }

    /**
     * Runs after the assistant answered.
     */
    /**
     * @param  array<int, array{id: string, name: string, arguments: array<string, mixed>, success: bool|null, error: string|null}>  $toolCalls
     */
    protected function afterAnswer(string $prompt, string $answer, ?Usage $usage, array $toolCalls = []): void
    {
        $plugin = $this->plugin();

        AnswerGenerated::dispatch(
            Filament::auth()->user(),
            Filament::getCurrentOrDefaultPanel()?->getId() ?? 'default',
            Filament::getTenant(),
            $plugin->getProvider(),
            $plugin->getModel(),
            $prompt,
            $answer,
            $this->contextItems(),
            $this->scope,
            $usage,
            $toolCalls,
        );
    }

    /**
     * A human name for a tool, shown while it runs and under the answer.
     */
    protected function toolLabel(string $name): string
    {
        return Str::headline($name);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function describeToolCall(string $name, array $arguments): string
    {
        return __('filament-ai-prompter::prompter.using_tool', ['tool' => $this->toolLabel($name)]);
    }

    /**
     * Runs when the AI provider failed to answer.
     */
    protected function afterFailure(string $prompt, Throwable $exception): void
    {
        $plugin = $this->plugin();

        AnswerFailed::dispatch(
            Filament::auth()->user(),
            Filament::getCurrentOrDefaultPanel()?->getId() ?? 'default',
            Filament::getTenant(),
            $plugin->getProvider(),
            $plugin->getModel(),
            $prompt,
            $this->contextItems(),
            $this->scope,
            $exception,
        );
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

    /**
     * "New chat": asks for confirmation, then clears the conversation. A copy
     * is kept so it can be restored with "Undo" for a few seconds.
     */
    public function newConversationAction(): Action
    {
        return Action::make('newConversation')
            ->label(__('filament-ai-prompter::prompter.new_conversation'))
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-chat-bubble-left-right')
            ->modalHeading(__('filament-ai-prompter::prompter.confirm_new_conversation.heading'))
            ->modalDescription(__('filament-ai-prompter::prompter.confirm_new_conversation.description'))
            ->modalSubmitActionLabel(__('filament-ai-prompter::prompter.confirm_new_conversation.submit'))
            ->color('danger')
            ->disabled(fn (): bool => $this->pendingPrompt !== null)
            ->action(fn () => $this->clearConversation());
    }

    protected function clearConversation(): void
    {
        if ($this->pendingPrompt !== null) {
            return;
        }

        if ($this->messages === []) {
            $this->reset('context', 'prompt');

            return;
        }

        session()->put($this->sessionKey('previous'), $this->getState());

        $this->reset('messages', 'context', 'prompt', 'scope');

        Notification::make()
            ->title(__('filament-ai-prompter::prompter.conversation_cleared'))
            ->actions([
                Action::make('undo')
                    ->label(__('filament-ai-prompter::prompter.undo'))
                    ->link()
                    ->dispatch(static::RESTORE_EVENT)
                    ->close(),
            ])
            ->duration(static::UNDO_SECONDS * 1000)
            ->send();
    }

    #[On(self::RESTORE_EVENT)]
    public function restoreConversation(): void
    {
        $previous = session()->pull($this->sessionKey('previous'));

        if (! is_array($previous) || $this->pendingPrompt !== null) {
            return;
        }

        $this->restoreState($previous);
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

    /**
     * Without a scope or a mention no records are sent, so the user is told
     * how to add some. Override when the assistant gets data another way.
     */
    public function shouldShowContextHint(): bool
    {
        return blank($this->scope) && $this->context === [] && $this->getScopeOptions() !== [];
    }

    protected function sessionKey(string $suffix = 'current'): string
    {
        $panel = Filament::getCurrentOrDefaultPanel()?->getId() ?? 'default';
        $tenant = Filament::getTenant()?->getKey() ?? 'none';

        return "owlwire-ai-prompter.{$panel}.{$tenant}.{$suffix}";
    }

    /**
     * @return array{messages: array<int, mixed>, context: array<int, mixed>, scope: string|null}
     */
    protected function getState(): array
    {
        return [
            'messages' => $this->messages,
            'context' => $this->context,
            'scope' => $this->scope,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function restoreState(array $state): void
    {
        $this->messages = array_values(array_filter(
            (array) ($state['messages'] ?? []),
            fn (mixed $message): bool => is_array($message) && isset($message['role'], $message['content']),
        ));
        $this->context = array_values((array) ($state['context'] ?? []));
        $this->scope = is_string($state['scope'] ?? null) ? $state['scope'] : null;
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

    protected function view(): string
    {
        return 'filament-ai-prompter::livewire.prompter';
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        return [];
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = $this->view();

        return view($view, [
            'plugin' => $this->plugin(),
            ...$this->viewData(),
        ]);
    }
}
