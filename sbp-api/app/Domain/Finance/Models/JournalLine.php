<?php

namespace App\Domain\Finance\Models;

use App\Domain\Master\Models\Coa;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Quarry;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'journal_entry_id',
    'coa_id',
    'dr_amount',
    'cr_amount',
    'project_id',
    'quarry_id',
    'description',
])]
class JournalLine extends BaseModel
{
    protected $table = 'journal_lines';

    protected function casts(): array
    {
        return [
            'dr_amount' => 'decimal:2',
            'cr_amount' => 'decimal:2',
        ];
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function quarry(): BelongsTo
    {
        return $this->belongsTo(Quarry::class, 'quarry_id');
    }
}
