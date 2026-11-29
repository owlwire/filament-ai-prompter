<?php

namespace Owlwire\FilamentAiPrompter\Tests\Fixtures;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Customer $customer): bool
    {
        return $customer->name !== 'Top Secret Ltd';
    }
}
