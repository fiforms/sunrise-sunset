<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sabbath_date', 'name'])]
class Offering extends Model
{
    protected function casts(): array
    {
        return ['sabbath_date' => 'date:Y-m-d'];
    }
}
