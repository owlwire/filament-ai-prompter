<?php

namespace Owlwire\FilamentAiPrompter\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $guarded = [];

    protected $hidden = ['internal_notes'];
}
