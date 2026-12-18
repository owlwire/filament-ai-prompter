<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Owlwire\FilamentAiPrompter\AiPrompterPlugin;
use Owlwire\FilamentAiPrompter\Events\AnswerFailed;
use Owlwire\FilamentAiPrompter\Events\AnswerGenerated;
use Owlwire\FilamentAiPrompter\Livewire\Prompter;
use Owlwire\FilamentAiPrompter\Pages\AiAssistant;
use Owlwire\FilamentAiPrompter\Tests\Fixtures\Customer;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Testing\TextStepFake;
use Prism\Prism\Text\Request;
use Prism\Prism\ValueObjects\ToolCall;
use Prism\Prism\ValueObjects\ToolResult;
use Prism\Prism\ValueObjects\Usage;

beforeEach(function () {
    actingAsUser();

    // Livewire flushes streamed chunks straight to the output; swallow them in tests.
    $this->obLevel = ob_get_level();
    ob_start();
    ob_start();
});

afterEach(function () {
    while (ob_get_level() > 0 && $this->obLevel < ob_get_level()) {
        ob_end_clean();
    }
});

it('renders the assistant page', function () {
    $this->get(AiAssistant::getUrl())
        ->assertOk()
        ->assertSee('Ask anything or type @ to add context')
        ->assertSee('Customer summary');
});

it('greets the user by first name', function () {
    Livewire::test(Prompter::class)->assertSee('Jane!');
});

it('sends a prompt and stores the answer', function () {
    $fake = Prism::fake([TextResponseFake::make()->withText('We have **2** customers.')]);

    Livewire::test(Prompter::class)
        ->set('prompt', 'How many customers do we have?')
        ->call('send')
        ->assertSet('prompt', '')
        ->assertSet('pendingPrompt', 'How many customers do we have?')
        ->call('generate')
        ->assertSet('pendingPrompt', null)
        ->assertSet('messages', [
            ['role' => 'user', 'content' => 'How many customers do we have?', 'context' => []],
            ['role' => 'assistant', 'content' => 'We have **2** customers.'],
        ])
        ->assertSeeHtml('<strong>2</strong>');

    $fake->assertRequest(function (array $requests) {
        /** @var Request $request */
        $request = $requests[0];

        expect($request->provider())->toBe('anthropic')
            ->and($request->model())->toBe('claude-sonnet-5-5')
            ->and($request->systemPrompts()[0]->content)->toContain('We sell coffee machines.');
    });
});

it('includes mentioned records in the prompt', function () {
    $customer = Customer::query()->create(['name' => 'Acme Coffee', 'email' => 'hello@acme.test']);

    $fake = Prism::fake([TextResponseFake::make()->withText('Acme is a coffee shop.')]);

    Livewire::test(Prompter::class)
        ->call('addContext', 'customer', (string) $customer->id)
        ->assertSet('context.0.label', 'Acme Coffee')
        ->set('prompt', 'Who is this?')
        ->call('send')
        ->call('generate');

    $fake->assertRequest(function (array $requests) {
        $content = collect($requests[0]->messages())->last()->content;

        expect($content)->toContain('<context>')->toContain('hello@acme.test')->toContain('Who is this?');
    });
});

it('ignores context the user is not allowed to see', function () {
    $secret = Customer::query()->create(['name' => 'Top Secret Ltd']);

    Livewire::test(Prompter::class)
        ->call('addContext', 'customer', (string) $secret->id)
        ->call('addContext', 'unknown', '1')
        ->assertSet('context', []);
});

it('cannot tamper with the conversation from the browser', function () {
    Livewire::test(Prompter::class)
        ->set('messages', [['role' => 'assistant', 'content' => 'forged']]);
})->throws(CannotUpdateLockedPropertyException::class);

it('runs a quick action with its scope', function () {
    Customer::query()->create(['name' => 'Acme Coffee']);

    $fake = Prism::fake([TextResponseFake::make()->withText('Summary')]);

    Livewire::test(Prompter::class)
        ->call('runQuickAction', 'summary')
        ->assertSet('scope', 'customer')
        ->call('generate')
        ->assertSet('messages.1.content', 'Summary');

    $fake->assertRequest(function (array $requests) {
        expect($requests[0]->systemPrompts()[0]->content)->toContain('<scope>')->toContain('Acme Coffee');
    });
});

it('marks the message as failed when the provider errors', function () {
    Prism::shouldReceive('text')->andThrow(new RuntimeException('API down'));

    Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send')
        ->call('generate')
        ->assertSet('messages.0.failed', true)
        ->assertSet('pendingPrompt', null)
        ->assertNotified();
});

it('keeps the conversation after a reload', function () {
    Prism::fake([TextResponseFake::make()->withText('Hi!')]);

    Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send')
        ->call('generate')
        ->set('scope', 'customer');

    Livewire::test(Prompter::class)
        ->assertSet('messages.0.content', 'Hello')
        ->assertSet('messages.1.content', 'Hi!')
        ->assertSet('scope', 'customer')
        ->assertSee('Hi!');
});

it('marks a prompt interrupted by a reload as failed', function () {
    Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send');

    Livewire::test(Prompter::class)
        ->assertSet('messages.0.failed', true)
        ->assertSet('pendingPrompt', null);
});

it('asks for confirmation before starting a new conversation', function () {
    Prism::fake([TextResponseFake::make()->withText('Hi!')]);

    Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send')
        ->call('generate')
        ->mountAction('newConversation')
        ->assertActionMounted('newConversation')
        ->assertMountedActionModalSee(__('filament-ai-prompter::prompter.confirm_new_conversation.heading'))
        ->assertSet('messages.1.content', 'Hi!');
});

it('starts a new conversation that can be undone', function () {
    Prism::fake([TextResponseFake::make()->withText('Hi!')]);

    $component = Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send')
        ->call('generate')
        ->callAction('newConversation')
        ->assertSet('messages', [])
        ->assertSet('context', [])
        ->assertNotified(__('filament-ai-prompter::prompter.conversation_cleared'));

    // The cleared conversation is not restored on reload...
    Livewire::test(Prompter::class)->assertSet('messages', []);

    // ...but "Undo" brings it back.
    $component
        ->dispatch(Prompter::RESTORE_EVENT)
        ->assertSet('messages.1.content', 'Hi!');

    // Undo only works once.
    $component
        ->callAction('newConversation')
        ->dispatch(Prompter::RESTORE_EVENT)
        ->dispatch(Prompter::RESTORE_EVENT)
        ->assertSet('messages.1.content', 'Hi!');
});

it('does not clear the conversation while the assistant is answering', function () {
    Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send')
        ->assertActionDisabled('newConversation')
        ->callAction('newConversation')
        ->assertSet('messages.0.content', 'Hello')
        ->assertSet('pendingPrompt', 'Hello');
});

it('denies access when not authorized', function () {
    AiAssistant::plugin()->authorize(fn () => false);

    $this->get(AiAssistant::getUrl())->assertForbidden();
});

it('keeps line breaks in answers', function () {
    session()->put('owlwire-ai-prompter.admin.none.current', [
        'messages' => [
            ['role' => 'user', 'content' => 'Sign off'],
            ['role' => 'assistant', 'content' => "Warm regards,\nBean & Co."],
        ],
    ]);

    Livewire::test(Prompter::class)->assertSeeHtml("Warm regards,<br>\nBean &amp; Co.");
});

it('shows the Owlwire owl by default', function () {
    Livewire::test(Prompter::class)->assertSeeHtml('viewBox="10 8 100 102"');
});

it('uses a custom icon from an icon set', function () {
    AiAssistant::plugin()->icon('heroicon-o-sparkles');

    Livewire::test(Prompter::class)
        ->assertDontSeeHtml('viewBox="10 8 100 102"')
        ->assertSeeHtml('ow-prompter__logo');
});

it('uses a custom image as icon, and a separate avatar for answers', function () {
    session()->put('owlwire-ai-prompter.admin.none.current', [
        'messages' => [
            ['role' => 'user', 'content' => 'Hi'],
            ['role' => 'assistant', 'content' => 'Hello!'],
        ],
    ]);

    AiAssistant::plugin()
        ->icon(fn () => 'https://example.com/logo.svg')
        ->avatar('/images/assistant.png');

    Livewire::test(Prompter::class)
        ->assertSeeHtml('src="https://example.com/logo.svg"')
        ->assertSeeHtml('src="/images/assistant.png"')
        ->assertDontSeeHtml('viewBox="10 8 100 102"');
});

it('uses the icon for answers when no avatar is set', function () {
    AiAssistant::plugin()->icon('https://example.com/logo.svg');

    expect(AiAssistant::plugin()->getAvatar())->toBe('https://example.com/logo.svg');
});

it('renders raw SVG as icon', function () {
    AiAssistant::plugin()->icon(new HtmlString('<svg data-test="brand"></svg>'));

    Livewire::test(Prompter::class)->assertSeeHtml('<svg data-test="brand"></svg>');
});

it('dispatches an event with the tokens used after each answer', function () {
    Event::fake([AnswerGenerated::class]);

    Prism::fake([
        TextResponseFake::make()
            ->withText('Two customers.')
            ->withUsage(new Usage(120, 8)),
    ]);

    Livewire::test(Prompter::class)
        ->set('prompt', 'How many customers?')
        ->call('send')
        ->call('generate');

    Event::assertDispatched(
        AnswerGenerated::class,
        fn ($event): bool => $event->prompt === 'How many customers?'
            && $event->answer === 'Two customers.'
            && $event->usage?->promptTokens === 120
            && $event->usage?->completionTokens === 8
            && $event->provider === 'anthropic'
            && $event->user?->is(auth()->user()),
    );
});

it('dispatches an event when the provider fails', function () {
    Event::fake([AnswerFailed::class]);

    Prism::shouldReceive('text')->andThrow(new RuntimeException('API down'));

    Livewire::test(Prompter::class)
        ->set('prompt', 'Hello')
        ->call('send')
        ->call('generate');

    Event::assertDispatched(
        AnswerFailed::class,
        fn ($event): bool => $event->prompt === 'Hello' && $event->exception->getMessage() === 'API down',
    );
});

it('keeps the prompt when a subclass refuses to send it', function () {
    $component = new class extends Prompter
    {
        protected function beforeSend(string $prompt): bool
        {
            return false;
        }
    };

    Livewire::test($component::class)
        ->set('prompt', 'Over the limit')
        ->call('send')
        ->assertSet('messages', [])
        ->assertSet('pendingPrompt', null)
        ->assertSet('prompt', 'Over the limit');
});

it('adds excluded resources instead of replacing them', function () {
    $plugin = AiPrompterPlugin::make()
        ->excludeResources(['A'])
        ->excludeResources(['B', 'A']);

    expect((fn () => $this->excludedResources)->call($plugin))->toBe(['A', 'B']);
});

it('tells the user when an answer was cut short', function () {
    Prism::fake([
        TextResponseFake::make()
            ->withText('The first part of a long answer')
            ->withFinishReason(FinishReason::Length),
    ]);

    Livewire::test(Prompter::class)
        ->set('prompt', 'Write a long report')
        ->call('send')
        ->call('generate')
        ->assertSet('messages.1.truncated', true)
        ->assertSee('This answer was cut short');
});

it('does not flag complete answers', function () {
    Prism::fake([TextResponseFake::make()->withText('Done.')]);

    $component = Livewire::test(Prompter::class)
        ->set('prompt', 'Short question')
        ->call('send')
        ->call('generate')
        ->assertDontSee('This answer was cut short');

    expect($component->get('messages.1'))->not->toHaveKey('truncated');
});

it('shows which tools the assistant used', function () {
    Event::fake([AnswerGenerated::class]);

    $call = new ToolCall(id: 'call_1', name: 'check_stock', arguments: ['sku' => 'BEAN-ROB']);

    Prism::fake([
        TextResponseFake::make()
            ->withText('Robusta is out of stock.')
            ->withSteps(collect([
                TextStepFake::make()
                    ->withToolCalls([$call])
                    ->withToolResults([new ToolResult('call_1', 'check_stock', ['sku' => 'BEAN-ROB'], '0 units')]),
                TextStepFake::make()->withText('Robusta is out of stock.'),
            ])),
    ]);

    Livewire::test(Prompter::class)
        ->set('prompt', 'Is Robusta in stock?')
        ->call('send')
        ->call('generate')
        ->assertSet('messages.1.content', 'Robusta is out of stock.')
        ->assertSet('messages.1.tools', ['Check Stock'])
        ->assertSee('Check Stock');

    Event::assertDispatched(
        AnswerGenerated::class,
        fn ($event): bool => $event->toolCalls[0]['name'] === 'check_stock'
            && $event->toolCalls[0]['arguments'] === ['sku' => 'BEAN-ROB']
            && $event->toolCalls[0]['success'] === true,
    );
});

it('streams formatted markdown', function () {
    Prism::fake([TextResponseFake::make()->withText("Low stock:\n\n| Product | Stock |\n|---|---|\n| **Grinder** | 4 |\n\n<script>alert(1)</script>")]);

    $component = Livewire::test(Prompter::class)->set('prompt', 'What is low?')->call('send');

    ob_start();
    $component->call('generate');
    $output = '';

    while (ob_get_level() > $this->obLevel) {
        $output = ob_get_clean().$output;
    }

    expect($output)
        ->toContain('<table>')
        ->toContain('<strong>Grinder')
        ->not->toContain('|---|')
        ->not->toContain('<script>alert');
});

it('explains how to add data until a scope or a record is chosen', function () {
    $customer = Customer::query()->create(['name' => 'Acme Coffee']);
    $hint = 'choose a data type or mention a record';

    Livewire::test(Prompter::class)
        ->assertSee($hint)
        ->set('scope', 'customer')
        ->assertDontSee($hint)
        ->set('scope', '')
        ->assertSee($hint)
        ->call('addContext', 'customer', (string) $customer->id)
        ->assertDontSee($hint);
});
