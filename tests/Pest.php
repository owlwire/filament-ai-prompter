<?php

use Owlwire\FilamentAiPrompter\Tests\Fixtures\User;
use Owlwire\FilamentAiPrompter\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function actingAsUser(array $attributes = []): User
{
    $user = User::query()->create([
        'name' => 'Jane Doe',
        'email' => 'user@example.com',
        'password' => bcrypt('password'),
        ...$attributes,
    ]);

    test()->actingAs($user);

    return $user;
}
