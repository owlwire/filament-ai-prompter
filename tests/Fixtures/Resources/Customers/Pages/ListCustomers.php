<?php

namespace Owlwire\FilamentAiPrompter\Tests\Fixtures\Resources\Customers\Pages;

use Filament\Resources\Pages\ListRecords;
use Owlwire\FilamentAiPrompter\Tests\Fixtures\Resources\Customers\CustomerResource;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;
}
