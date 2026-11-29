<?php

namespace Owlwire\FilamentAiPrompter\Enums;

enum Mode: string
{
    case Ask = 'ask';

    public function getLabel(): string
    {
        return __('filament-ai-prompter::prompter.modes.'.$this->value);
    }
}
