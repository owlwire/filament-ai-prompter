<?php

namespace Owlwire\FilamentAiPrompter;

use BackedEnum;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Support\Concerns\EvaluatesClosures;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Owlwire\FilamentAiPrompter\Context\ContextProvider;
use Owlwire\FilamentAiPrompter\Context\ContextRegistry;
use Owlwire\FilamentAiPrompter\Context\ResourceContextProvider;
use Owlwire\FilamentAiPrompter\Enums\Mode;
use Owlwire\FilamentAiPrompter\Livewire\Prompter;
use Owlwire\FilamentAiPrompter\Pages\AiAssistant;
use UnitEnum;

class AiPrompterPlugin implements Plugin
{
    use EvaluatesClosures;

    protected string|Closure|null $provider = null;

    protected string|Closure|null $model = null;

    protected int|Closure|null $maxTokens = null;

    protected float|Closure|null $temperature = null;

    protected string|Closure|null $systemPrompt = null;

    protected string|Closure|null $greeting = null;

    protected string|Closure|null $placeholder = null;

    protected string|Htmlable|Closure|null $icon = null;

    protected string|Htmlable|Closure|null $avatar = null;

    /**
     * @var array<class-string<resource>>|Closure|null
     */
    protected array|Closure|null $resources = null;

    /**
     * @var array<class-string<resource>>
     */
    protected array $excludedResources = [];

    /**
     * @var array<ContextProvider|class-string<ContextProvider>>
     */
    protected array $contextProviders = [];

    /**
     * @var array<QuickAction>|Closure
     */
    protected array|Closure $quickActions = [];

    /**
     * @var array<string>
     */
    protected array $hiddenAttributes = [];

    /**
     * @var array<Mode|BackedEnum>
     */
    protected array $modes = [Mode::Ask];

    protected bool|Closure $hasPage = true;

    protected bool|Closure $isAuthorized = true;

    protected string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected string|UnitEnum|null $navigationGroup = null;

    protected ?int $navigationSort = null;

    protected string|Closure|null $navigationLabel = null;

    protected ?string $slug = null;

    /**
     * @var class-string<Prompter>
     */
    protected string $component = Prompter::class;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'owlwire-ai-prompter';
    }

    public function register(Panel $panel): void
    {
        if ($this->evaluate($this->hasPage)) {
            $panel->pages([AiAssistant::class]);
        }
    }

    public function boot(Panel $panel): void
    {
        //
    }

    /**
     * Swap the Livewire component that renders the assistant. Used by
     * extensions (such as Owlwire AI Prompter Pro) to add features.
     *
     * @param  class-string<Prompter>  $component
     */
    public function component(string $component): static
    {
        $this->component = $component;

        return $this;
    }

    /**
     * @return class-string<Prompter>
     */
    public function getComponent(): string
    {
        return $this->component;
    }

    // ---------------------------------------------------------------------
    // Model configuration
    // ---------------------------------------------------------------------

    /**
     * @param  string|Closure  $provider  Any Prism provider: anthropic, openai, gemini, ollama, ...
     */
    public function provider(string|Closure $provider, string|Closure|null $model = null): static
    {
        $this->provider = $provider;

        if ($model !== null) {
            $this->model = $model;
        }

        return $this;
    }

    public function model(string|Closure $model): static
    {
        $this->model = $model;

        return $this;
    }

    public function maxTokens(int|Closure|null $maxTokens): static
    {
        $this->maxTokens = $maxTokens;

        return $this;
    }

    public function temperature(float|Closure|null $temperature): static
    {
        $this->temperature = $temperature;

        return $this;
    }

    /**
     * Extra instructions appended to the built-in system prompt, e.g. a description of your business.
     */
    public function systemPrompt(string|Closure|null $prompt): static
    {
        $this->systemPrompt = $prompt;

        return $this;
    }

    public function getProvider(): string
    {
        return (string) ($this->evaluate($this->provider) ?? config('filament-ai-prompter.provider'));
    }

    public function getModel(): string
    {
        return (string) ($this->evaluate($this->model) ?? config('filament-ai-prompter.model'));
    }

    public function getMaxTokens(): ?int
    {
        return $this->evaluate($this->maxTokens) ?? config('filament-ai-prompter.max_tokens');
    }

    public function getTemperature(): ?float
    {
        return $this->evaluate($this->temperature) ?? config('filament-ai-prompter.temperature');
    }

    public function getSystemPrompt(): ?string
    {
        return $this->evaluate($this->systemPrompt);
    }

    // ---------------------------------------------------------------------
    // UI
    // ---------------------------------------------------------------------

    /**
     * Heading shown above the prompt. The closure receives `$user`.
     */
    public function greeting(string|Closure|null $greeting): static
    {
        $this->greeting = $greeting;

        return $this;
    }

    public function placeholder(string|Closure|null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /**
     * The assistant's icon, shown next to the greeting and, unless avatar()
     * is set, next to every answer. Accepts an icon name (any Blade Icons set,
     * e.g. "heroicon-o-sparkles"), an image URL or path, or raw HTML/SVG.
     * Defaults to the Owlwire owl.
     */
    public function icon(string|Htmlable|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * The icon shown next to each answer, when it should differ from icon().
     */
    public function avatar(string|Htmlable|Closure|null $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getIcon(): string|Htmlable|null
    {
        $icon = $this->evaluate($this->icon);

        return filled($icon) ? $icon : null;
    }

    public function getAvatar(): string|Htmlable|null
    {
        $avatar = $this->evaluate($this->avatar);

        return filled($avatar) ? $avatar : $this->getIcon();
    }

    /**
     * @param  array<QuickAction>|Closure  $actions
     */
    public function quickActions(array|Closure $actions): static
    {
        $this->quickActions = $actions;

        return $this;
    }

    public function getGreeting(): string
    {
        $user = Filament::auth()->user();

        $greeting = $this->evaluate($this->greeting, [
            'user' => $user,
        ], [
            Authenticatable::class => $user,
        ]);

        if (filled($greeting)) {
            return $greeting;
        }

        $period = match (true) {
            now()->hour < 12 => 'morning',
            now()->hour < 19 => 'afternoon',
            default => 'evening',
        };

        $name = $user ? Filament::getUserName($user) : null;

        return $name
            ? __("filament-ai-prompter::prompter.greeting.{$period}_name", ['name' => str($name)->before(' ')])
            : __("filament-ai-prompter::prompter.greeting.{$period}");
    }

    public function getPlaceholder(): string
    {
        return $this->evaluate($this->placeholder) ?? __('filament-ai-prompter::prompter.placeholder');
    }

    /**
     * @return array<string, QuickAction>
     */
    public function getQuickActions(): array
    {
        return collect($this->evaluate($this->quickActions))
            ->filter(fn (QuickAction $action): bool => $action->isVisible())
            ->keyBy(fn (QuickAction $action): string => $action->getName())
            ->all();
    }

    // ---------------------------------------------------------------------
    // Modes (extension point used by the Pro package)
    // ---------------------------------------------------------------------

    /**
     * @param  array<Mode|BackedEnum>  $modes
     */
    public function modes(array $modes): static
    {
        $this->modes = $modes;

        return $this;
    }

    /**
     * @return array<Mode|BackedEnum>
     */
    public function getModes(): array
    {
        return $this->modes;
    }

    // ---------------------------------------------------------------------
    // Context
    // ---------------------------------------------------------------------

    /**
     * Resources that can be mentioned with "@". Defaults to every resource in the panel.
     *
     * @param  array<class-string<resource>>|Closure|null  $resources
     */
    public function resources(array|Closure|null $resources): static
    {
        $this->resources = $resources;

        return $this;
    }

    /**
     * @param  array<class-string<resource>>  $resources
     */
    public function excludeResources(array $resources): static
    {
        $this->excludedResources = array_values(array_unique([...$this->excludedResources, ...$resources]));

        return $this;
    }

    /**
     * Custom context providers, in addition to the resources.
     *
     * @param  array<ContextProvider|class-string<ContextProvider>>  $providers
     */
    public function contextProviders(array $providers): static
    {
        $this->contextProviders = [...$this->contextProviders, ...$providers];

        return $this;
    }

    /**
     * Attributes that are never sent to the AI provider (merged with the config).
     *
     * @param  array<string>  $attributes
     */
    public function hiddenAttributes(array $attributes): static
    {
        $this->hiddenAttributes = $attributes;

        return $this;
    }

    /**
     * @return array<string>
     */
    public function getHiddenAttributes(): array
    {
        return array_values(array_unique([
            ...config('filament-ai-prompter.hidden_attributes', []),
            ...$this->hiddenAttributes,
        ]));
    }

    /**
     * @return array<class-string<resource>>
     */
    public function getResources(): array
    {
        $resources = $this->evaluate($this->resources) ?? Filament::getCurrentOrDefaultPanel()?->getResources() ?? [];

        return array_values(array_diff($resources, $this->excludedResources));
    }

    public function getContextRegistry(): ContextRegistry
    {
        $registry = new ContextRegistry;

        foreach ($this->getResources() as $resource) {
            $registry->register(new ResourceContextProvider($resource, $this->getHiddenAttributes()));
        }

        foreach ($this->contextProviders as $provider) {
            $registry->register(is_string($provider) ? app($provider) : $provider);
        }

        return $registry;
    }

    // ---------------------------------------------------------------------
    // Page & authorization
    // ---------------------------------------------------------------------

    /**
     * Register the dedicated assistant page. Disable it if you only render
     * the <livewire:owlwire-ai-prompter /> component yourself.
     */
    public function page(bool|Closure $condition = true): static
    {
        $this->hasPage = $condition;

        return $this;
    }

    /**
     * Who can use the assistant, e.g. fn ($user) => $user->can('use-ai').
     */
    public function authorize(bool|Closure $condition): static
    {
        $this->isAuthorized = $condition;

        return $this;
    }

    public function isAuthorized(): bool
    {
        $user = Filament::auth()->user();

        return (bool) $this->evaluate($this->isAuthorized, [
            'user' => $user,
        ], [
            Authenticatable::class => $user,
        ]);
    }

    public function navigationIcon(string|BackedEnum|null $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function navigationGroup(string|UnitEnum|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function navigationLabel(string|Closure|null $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function slug(?string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getNavigationIcon(): string|BackedEnum|null
    {
        return $this->navigationIcon;
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->navigationGroup;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function getNavigationLabel(): string
    {
        return $this->evaluate($this->navigationLabel) ?? __('filament-ai-prompter::prompter.navigation_label');
    }

    public function getSlug(): string
    {
        return $this->slug ?? 'ai-assistant';
    }
}
