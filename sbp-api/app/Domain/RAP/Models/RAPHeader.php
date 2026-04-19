<?php

namespace App\Domain\RAP\Models;

use App\Domain\Master\Models\Project;
use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['project_id', 'version', 'revision_number', 'status', 'total_value', 'created_by'])]
class RAPHeader extends BaseModel
{
    protected $table = 'rap_headers';

    protected function casts(): array
    {
        return [
            'total_value' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RAPItem::class, 'rap_header_id')->orderBy('sort_order');
    }
}
