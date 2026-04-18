<?php

namespace App\Domain\RAP\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['rap_header_id', 'parent_id', 'code', 'description', 'unit', 'volume_planned', 'sort_order', 'level'])]
class RAPItem extends BaseModel
{
    protected $table = 'rap_items';

    protected function casts(): array
    {
        return [
            'volume_planned' => 'decimal:4',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(RAPHeader::class, 'rap_header_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(RAPMaterial::class, 'rap_item_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(RAPEquipment::class, 'rap_item_id');
    }

    public function labor(): HasMany
    {
        return $this->hasMany(RAPLaborRate::class, 'rap_item_id');
    }

    public function overheads(): HasMany
    {
        return $this->hasMany(RAPOverhead::class, 'rap_item_id');
    }
}
