<?php

namespace App\Domain\RAP\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rap_item_id', 'description', 'type', 'value', 'apply_to', 'total_cost'])]
class RAPOverhead extends BaseModel
{
    protected $table = 'rap_overheads';

    protected function casts(): array
    {
        return [
            'value' => 'decimal:4',
            'total_cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RAPItem::class, 'rap_item_id');
    }
}
