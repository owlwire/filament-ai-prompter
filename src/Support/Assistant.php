<?php

namespace Owlwire\FilamentAiPrompter\Support;

use Closure;
use Filament\Facades\Filament;
use Generator;
use Owlwire\FilamentAiPrompter\AiPrompterPlugin;
use Owlwire\FilamentAiPrompter\Context\ContextItem;
use Owlwire\FilamentAiPrompter\Context\ContextRegistry;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Streaming\Events\StreamEndEvent;
use Prism\Prism\Streaming\Events\TextDeltaEvent;
use Prism\Prism\Streaming\Events\ToolCallEvent;
use Prism\Prism\Streaming\Events\ToolResultEvent;
use Prism\Prism\Text\PendingRequest;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;
use Prism\Prism\ValueObjects\Usage;

/**
 * Builds the request sent to the AI provider from the conversation state.
 */
class Assistant
{
    protected ContextRegistry $registry;

    protected ?Usage $usage = null;

    protected ?FinishReason $finishReason = null;

    /**
     * @var array<int, array{id: string, name: string, arguments: array<string, mixed>, success: bool|null, error: string|null}>
     */
    protected array $toolCalls = [];

    protected ?Closure $toolCallCallback = null;

    public function __construct(protected AiPrompterPlugin $plugin)
    {
        $this->registry = $plugin->getContextRegistry();
    }

    /**
     * Streams the answer as text chunks.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  array<ContextItem>  $context
     * @return Generator<int, string>
     */
    public function stream(string $prompt, array $history = [], array $context = [], ?string $scope = null): Generator
    {
        $this->usage = null;
        $this->finishReason = null;
        $this->toolCalls = [];

        foreach ($this->request($prompt, $history, $context, $scope)->asStream() as $event) {
            if ($event instanceof TextDeltaEvent) {
                yield $event->delta;
            }

            if ($event instanceof ToolCallEvent) {
                $this->recordToolCall($event);
            }

            if ($event instanceof ToolResultEvent) {
                $this->recordToolResult($event);
            }

            if ($event instanceof StreamEndEvent) {
                $this->usage = $event->usage;
                $this->finishReason = $event->finishReason;
            }
        }
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  array<ContextItem>  $context
     */
    public function ask(string $prompt, array $history = [], array $context = [], ?string $scope = null): string
    {
        $response = $this->request($prompt, $history, $context, $scope)->asText();

        $this->usage = $response->usage;
        $this->finishReason = $response->finishReason;

        return $response->text;
    }

    /**
     * Tokens used by the last answer, when the provider reports them.
     */
    public function getUsage(): ?Usage
    {
        return $this->usage;
    }

    /**
     * Called with the tool name and arguments whenever the model calls a
     * tool while streaming, e.g. to show what the assistant is doing.
     *
     * @param  Closure(string, array<string, mixed>): void  $callback
     */
    public function onToolCall(Closure $callback): static
    {
        $this->toolCallCallback = $callback;

        return $this;
    }

    /**
     * Tools called while producing the last streamed answer.
     *
     * @return array<int, array{id: string, name: string, arguments: array<string, mixed>, success: bool|null, error: string|null}>
     */
    public function getToolCalls(): array
    {
        return $this->toolCalls;
    }

    protected function recordToolCall(ToolCallEvent $event): void
    {
        $arguments = $event->toolCall->arguments();

        $this->toolCalls[] = [
            'id' => $event->toolCall->id,
            'name' => $event->toolCall->name,
            'arguments' => $arguments,
            'success' => null,
            'error' => null,
        ];

        if ($this->toolCallCallback) {
            ($this->toolCallCallback)($event->toolCall->name, $arguments);
        }
    }

    protected function recordToolResult(ToolResultEvent $event): void
    {
        foreach ($this->toolCalls as $index => $call) {
            if ($call['id'] === $event->toolResult->toolCallId) {
                $this->toolCalls[$index]['success'] = $event->success;
                $this->toolCalls[$index]['error'] = $event->error;
            }
        }
    }

    /**
     * Whether the last answer stopped because it reached maxTokens().
     */
    public function wasTruncated(): bool
    {
        return $this->finishReason === FinishReason::Length;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  array<ContextItem>  $context
     */
    public function request(string $prompt, array $history = [], array $context = [], ?string $scope = null): PendingRequest
    {
        $limit = (int) config('filament-ai-prompter.history_limit', 20);

        $messages = collect($history)
            ->take(-$limit)
            ->map(fn (array $message) => $message['role'] === 'assistant'
                ? new AssistantMessage($message['content'])
                : new UserMessage($message['content']))
            ->push(new UserMessage($this->buildUserMessage($prompt, $context)))
            ->all();

        $request = Prism::text()
            ->using($this->plugin->getProvider(), $this->plugin->getModel())
            ->withSystemPrompt($this->buildSystemPrompt($scope))
            ->withMessages($messages);

        if ($maxTokens = $this->plugin->getMaxTokens()) {
            $request->withMaxTokens($maxTokens);
        }

        if (($temperature = $this->plugin->getTemperature()) !== null) {
            $request->usingTemperature($temperature);
        }

        return $request;
    }

    public function buildSystemPrompt(?string $scope = null): string
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $tenant = Filament::getTenant();
        $user = Filament::auth()->user();

        $lines = [
            'You are an AI assistant embedded in the "'.strip_tags((string) ($panel?->getBrandName() ?? config('app.name'))).'" admin panel.',
            'Answer questions about the data provided to you. Be concise and use Markdown when it helps (lists, tables).',
            'Only rely on the data given in this conversation. If the information needed is not available, say so and suggest which record the user could mention with "@".',
            'Never invent records, numbers or URLs.',
            'Reply in the same language as the user.',
            'Current date and time: '.now()->toDayDateTimeString().' ('.config('app.timezone').').',
        ];

        if ($user) {
            $lines[] = 'Current user: '.Filament::getUserName($user).'.';
        }

        if ($tenant) {
            $lines[] = 'Current tenant: '.strip_tags((string) Filament::getTenantName($tenant)).'.';
        }

        $available = collect($this->registry->available())
            ->map(fn ($provider) => $provider->getLabel())
            ->implode(', ');

        if ($available !== '') {
            $lines[] = "Data types the user can mention: {$available}.";
        }

        if ($custom = $this->plugin->getSystemPrompt()) {
            $lines[] = '';
            $lines[] = $custom;
        }

        if ($scope && ($description = $this->registry->get($scope)?->describeScope((int) config('filament-ai-prompter.scope_records_limit', 25)))) {
            $lines[] = '';
            $lines[] = '<scope>';
            $lines[] = $description;
            $lines[] = '</scope>';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<ContextItem>  $context
     */
    public function buildUserMessage(string $prompt, array $context = []): string
    {
        $blocks = collect($context)
            ->map(fn (ContextItem $item): ?string => $this->registry->resolve($item))
            ->filter()
            ->map(fn (string $content): string => "<context>\n{$content}\n</context>");

        if ($blocks->isEmpty()) {
            return $prompt;
        }

        return $blocks->push($prompt)->implode("\n\n");
    }
}
