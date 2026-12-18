@php
    $scopeOptions = $this->getScopeOptions();
    $quickActions = $plugin->getQuickActions();
    $avatar = $plugin->getAvatar();
@endphp

<div
    class="ow-prompter"
    x-load
    x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('prompter', 'owlwire/filament-ai-prompter') }}"
    x-data="owlwirePrompter({ placeholder: @js($plugin->getPlaceholder()) })"
    x-on:keydown.window.escape="closeMentions()"
>
    {{-- Greeting --}}
    <header class="ow-prompter__header">
        <x-filament-ai-prompter::assistant-icon :icon="$plugin->getIcon()" class="ow-prompter__logo" />
        <h1 class="ow-prompter__greeting">{{ $plugin->getGreeting() }}</h1>

        @if (count($messages))
            <button
                type="button"
                class="ow-prompter__new"
                wire:click="mountAction('newConversation')"
                wire:loading.attr="disabled"
                wire:target="send,generate,mountAction"
                @disabled($pendingPrompt)
            >
                <x-filament::icon icon="heroicon-m-plus" class="ow-icon" />
                {{ __('filament-ai-prompter::prompter.new_conversation') }}
            </button>
        @endif
    </header>

    {{-- Conversation --}}
    @if (count($messages) || $pendingPrompt)
        <div class="ow-prompter__thread" x-ref="thread">
            @foreach ($messages as $message)
                <div @class([
                    'ow-message',
                    'ow-message--user' => $message['role'] === 'user',
                    'ow-message--assistant' => $message['role'] === 'assistant',
                    'ow-message--failed' => $message['failed'] ?? false,
                ]) wire:key="message-{{ $loop->index }}">
                    @if ($message['role'] === 'assistant')
                        <x-filament-ai-prompter::assistant-icon :icon="$avatar" class="ow-message__avatar" />
                        <div class="ow-message__body ow-prose">
                            {!! \Owlwire\FilamentAiPrompter\Support\Markdown::render($message['content']) !!}

                            @if (! empty($message['tools']))
                                <div class="ow-message__tools">
                                    <x-filament::icon icon="heroicon-m-wrench-screwdriver" class="ow-icon ow-icon--sm" />
                                    @foreach ($message['tools'] as $tool)
                                        <span class="ow-chip ow-chip--small">{{ $tool }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($message['truncated'] ?? false)
                                <p class="ow-message__notice">{{ __('filament-ai-prompter::prompter.truncated') }}</p>
                            @endif
                        </div>
                    @else
                        <div class="ow-message__body">
                            @if (! empty($message['context']))
                                <div class="ow-message__context">
                                    @foreach ($message['context'] as $label)
                                        <span class="ow-chip ow-chip--small">@ {{ $label }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <p>{{ $message['content'] }}</p>
                            @if ($message['failed'] ?? false)
                                <p class="ow-message__error">{{ __('filament-ai-prompter::prompter.errors.failed') }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach

            @if ($pendingPrompt)
                <div class="ow-message ow-message--assistant" wire:key="message-pending">
                    <x-filament-ai-prompter::assistant-icon :icon="$avatar" class="ow-message__avatar ow-message__avatar--thinking" />
                    <div class="ow-message__body ow-prose ow-message__stream">
                        <p class="ow-message__activity" wire:stream="activity"></p>
                        <div class="ow-message__answer" wire:stream="answer"></div><span class="ow-cursor"></span>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Prompt box --}}
    <form
        class="ow-prompter__box"
        wire:submit="send"
        x-on:click="if (! $event.target.closest('select, button, a, input, textarea, label, .ow-mentions')) $refs.input.focus()"
    >
        @if (count($context))
            <div class="ow-prompter__context">
                @foreach ($context as $index => $item)
                    <span class="ow-chip" wire:key="context-{{ $item['provider'] }}-{{ $item['id'] }}">
                        <span class="ow-chip__type">{{ $item['description'] }}</span>
                        {{ $item['label'] }}
                        <button type="button" class="ow-chip__remove" wire:click="removeContext({{ $index }})"
                            aria-label="{{ __('filament-ai-prompter::prompter.remove_context') }}">
                            <x-filament::icon icon="heroicon-m-x-mark" class="ow-icon ow-icon--sm" />
                        </button>
                    </span>
                @endforeach
            </div>
        @endif

        <textarea
            x-ref="input"
            wire:model="prompt"
            rows="3"
            class="ow-prompter__input"
            x-bind:placeholder="placeholder"
            x-on:input="onInput($event)"
            x-on:keydown="onKeydown($event)"
            x-on:click="onInput($event)"
            @disabled($pendingPrompt)
        ></textarea>

        {{-- @ mention suggestions --}}
        <div class="ow-mentions" x-show="mentions.open" x-cloak x-transition.opacity>
            <template x-if="mentions.loading && ! mentions.items.length">
                <div class="ow-mentions__empty">{{ __('filament-ai-prompter::prompter.searching') }}</div>
            </template>
            <template x-if="! mentions.loading && ! mentions.items.length">
                <div class="ow-mentions__empty">{{ __('filament-ai-prompter::prompter.no_results') }}</div>
            </template>
            <template x-for="(item, index) in mentions.items" x-bind:key="item.provider + ':' + item.id">
                <button
                    type="button"
                    class="ow-mentions__item"
                    x-bind:class="{ 'is-active': index === mentions.active }"
                    x-on:mouseenter="mentions.active = index"
                    x-on:click.stop="selectMention(item)"
                >
                    <span class="ow-mentions__label" x-text="item.label"></span>
                    <span class="ow-mentions__type" x-text="item.description"></span>
                </button>
            </template>
        </div>

        <div class="ow-prompter__toolbar">
            <div class="ow-prompter__toolbar-start">
                @if (count($plugin->getModes()) > 1)
                    <label class="ow-select">
                        <x-filament::icon icon="heroicon-o-chat-bubble-left" class="ow-icon" />
                        <select wire:model.live="mode">
                            @foreach ($plugin->getModes() as $availableMode)
                                <option value="{{ $availableMode->value }}">{{ $availableMode->getLabel() }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif

                @if (count($scopeOptions))
                    <label class="ow-select">
                        <x-filament::icon icon="heroicon-o-circle-stack" class="ow-icon" />
                        <select wire:model.live="scope">
                            <option value="">{{ __('filament-ai-prompter::prompter.scope.all') }}</option>
                            @foreach ($scopeOptions as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <button type="button" class="ow-button ow-button--icon" x-on:click.stop="startMention()"
                        title="{{ __('filament-ai-prompter::prompter.add_context') }}"
                        aria-label="{{ __('filament-ai-prompter::prompter.add_context') }}">
                        <x-filament::icon icon="heroicon-m-plus" class="ow-icon" />
                    </button>
                @endif
            </div>

            <div class="ow-prompter__toolbar-end">
                <span class="ow-prompter__model" title="{{ $plugin->getProvider() }}">
                    <x-filament::icon icon="heroicon-o-cpu-chip" class="ow-icon" />
                    {{ $plugin->getModel() }}
                </span>

                <span class="ow-divider"></span>

                <button type="submit" class="ow-button ow-button--icon ow-button--send"
                    @disabled($pendingPrompt)
                    aria-label="{{ __('filament-ai-prompter::prompter.send') }}">
                    <x-filament::loading-indicator class="ow-icon" wire:loading wire:target="send,generate" />
                    <x-filament::icon icon="heroicon-o-paper-airplane" class="ow-icon" wire:loading.remove wire:target="send,generate" />
                </button>
            </div>
        </div>
    </form>

    @if ($this->shouldShowContextHint())
        <p class="ow-prompter__hint">{{ __('filament-ai-prompter::prompter.context_hint') }}</p>
    @endif

    {{-- Quick actions --}}
    @if (count($quickActions) && ! count($messages))
        <div class="ow-prompter__actions">
            @foreach ($quickActions as $name => $action)
                <button type="button" class="ow-button ow-button--pill" wire:click="runQuickAction(@js($name))" wire:key="quick-action-{{ $name }}">
                    @if ($icon = $action->getIcon())
                        <x-filament::icon :icon="$icon" class="ow-icon" />
                    @endif
                    {{ $action->getLabel() }}
                </button>
            @endforeach
        </div>
    @endif
    <x-filament-actions::modals />
</div>
