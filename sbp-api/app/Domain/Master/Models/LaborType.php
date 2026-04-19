<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['code', 'name', 'daily_rate'])]
class LaborType extends BaseModel
{
    use HasFactory;

    protected $table = 'labor_types';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2',
        ];
    }
}
