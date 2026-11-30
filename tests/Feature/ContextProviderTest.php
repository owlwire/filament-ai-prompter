<?php

use Owlwire\FilamentAiPrompter\Context\ContextItem;
use Owlwire\FilamentAiPrompter\Pages\AiAssistant;
use Owlwire\FilamentAiPrompter\Tests\Fixtures\Customer;

beforeEach(function () {
    actingAsUser();

    $this->acme = Customer::query()->create([
        'name' => 'Acme Coffee',
        'email' => 'hello@acme.test',
        'iban' => 'PT50000000000000000000000',
        'internal_notes' => 'VIP',
    ]);

    Customer::query()->create(['name' => 'Top Secret Ltd', 'email' => 'secret@example.com']);

    $this->registry = AiAssistant::plugin()->getContextRegistry();
});

it('registers a context provider for every panel resource', function () {
    expect($this->registry->available())->toHaveKey('customer')
        ->and($this->registry->get('customer')->getLabel())->toBe('Customer');
});

it('searches records by the searchable attributes', function () {
    $results = $this->registry->search('acme');

    expect($results)->toHaveCount(1)
        ->and($results[0])->toBeInstanceOf(ContextItem::class)
        ->and($results[0]->label)->toBe('Acme Coffee')
        ->and($results[0]->provider)->toBe('customer');

    expect($this->registry->search('customer:hello@acme'))->toHaveCount(1);
});

it('never returns records the user cannot view', function () {
    $secret = Customer::query()->where('name', 'Top Secret Ltd')->first();

    expect($this->registry->search('secret'))->toBeEmpty()
        ->and($this->registry->get('customer')->find((string) $secret->id))->toBeNull()
        ->and($this->registry->get('customer')->resolve((string) $secret->id))->toBeNull();
});

it('resolves a record without hidden attributes', function () {
    $resolved = $this->registry->get('customer')->resolve((string) $this->acme->id);

    expect($resolved)
        ->toContain('Acme Coffee')
        ->toContain('hello@acme.test')
        ->not->toContain('VIP');
});

it('hides attributes configured on the plugin', function () {
    AiAssistant::plugin()->hiddenAttributes(['iban']);

    $resolved = AiAssistant::plugin()->getContextRegistry()->get('customer')->resolve((string) $this->acme->id);

    expect($resolved)->not->toContain('PT50');
});

it('describes a resource scope', function () {
    $description = $this->registry->get('customer')->describeScope(10);

    expect($description)
        ->toContain('total records: 2')
        ->toContain('Acme Coffee')
        ->not->toContain('Top Secret Ltd');
});

it('names related records instead of only sending their ids', function () {
    $referred = Customer::query()->create(['name' => 'Bean Bar', 'referrer_id' => $this->acme->id]);

    $resolved = $this->registry->get('customer')->resolve((string) $referred->id);

    expect($resolved)->toContain('"referrer": "Acme Coffee"');
});

it('does not name related records the user cannot view', function () {
    $secret = Customer::query()->where('name', 'Top Secret Ltd')->first();
    $referred = Customer::query()->create(['name' => 'Bean Bar', 'referrer_id' => $secret->id]);

    $resolved = $this->registry->get('customer')->resolve((string) $referred->id);
    $scope = $this->registry->get('customer')->describeScope(10);

    expect($resolved)->not->toContain('Top Secret')
        ->and($scope)->toContain('Bean Bar')->not->toContain('"referrer": "Top Secret Ltd"');
});
