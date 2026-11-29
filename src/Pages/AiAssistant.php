<?php

namespace Owlwire\FilamentAiPrompter\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Owlwire\FilamentAiPrompter\AiPrompterPlugin;
use UnitEnum;

class AiAssistant extends Page
{
    protected string $view = 'filament-ai-prompter::pages.ai-assistant';

    public static function plugin(?Panel $panel = null): AiPrompterPlugin
    {
        /** @var AiPrompterPlugin $plugin */
        $plugin = ($panel ?? Filament::getCurrentOrDefaultPanel())->getPlugin(app(AiPrompterPlugin::class)->getId());

        return $plugin;
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return static::plugin($panel)->getSlug();
    }

    public static function canAccess(): bool
    {
        return static::plugin()->isAuthorized();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return static::plugin()->getNavigationIcon();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::plugin()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return static::plugin()->getNavigationSort();
    }

    public static function getNavigationLabel(): string
    {
        return static::plugin()->getNavigationLabel();
    }

    public function getTitle(): string|Htmlable
    {
        return static::plugin()->getNavigationLabel();
    }

    public function getHeading(): string|Htmlable|null
    {
        // The prompter renders its own greeting.
        return null;
    }
}
