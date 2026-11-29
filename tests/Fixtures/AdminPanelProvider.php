<?php

namespace Owlwire\FilamentAiPrompter\Tests\Fixtures;

use Filament\Http\Middleware\Authenticate;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Owlwire\FilamentAiPrompter\AiPrompterPlugin;
use Owlwire\FilamentAiPrompter\QuickAction;
use Owlwire\FilamentAiPrompter\Tests\Fixtures\Resources\Customers\CustomerResource;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->resources([CustomerResource::class])
            ->plugin(
                AiPrompterPlugin::make()
                    ->provider('anthropic', 'claude-sonnet-5-5')
                    ->systemPrompt('We sell coffee machines.')
                    ->quickActions([
                        QuickAction::make('summary')
                            ->label('Customer summary')
                            ->prompt('Summarise our customers')
                            ->scope('customer'),
                    ]),
            )
            ->middleware([
                EncryptCookies::class,
                StartSession::class,
                ShareErrorsFromSession::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
