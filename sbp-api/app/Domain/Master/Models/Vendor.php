<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['code', 'name', 'type', 'phone', 'is_active'])]
class Vendor extends BaseModel
{
    protected $table = 'vendors';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
