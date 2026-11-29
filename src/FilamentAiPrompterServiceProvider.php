<?php

namespace Owlwire\FilamentAiPrompter;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Livewire\Livewire;
use Owlwire\FilamentAiPrompter\Livewire\Prompter;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentAiPrompterServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-ai-prompter';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }

    public function packageBooted(): void
    {
        Livewire::component('owlwire-ai-prompter', Prompter::class);

        FilamentAsset::register([
            Css::make('filament-ai-prompter', __DIR__.'/../resources/dist/filament-ai-prompter.css'),
            AlpineComponent::make('prompter', __DIR__.'/../resources/dist/components/prompter.js'),
        ], package: 'owlwire/filament-ai-prompter');
    }
}
