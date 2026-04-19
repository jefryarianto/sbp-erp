<?php

namespace App\Domain\Finance\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'journal_code',
    'journal_date',
    'description',
    'reference_type',
    'reference_id',
    'source',
    'posted',
    'fiscal_month',
    'fiscal_year',
])]
class JournalEntry extends BaseModel
{
    protected $table = 'journal_entries';

    protected function casts(): array
    {
        return [
            'journal_date' => 'date',
            'posted' => 'boolean',
            'fiscal_month' => 'integer',
            'fiscal_year' => 'integer',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'journal_entry_id');
    }
}
