<?php

namespace App\Domain\Master\Models;

use App\Domain\DailyReport\Models\DailyReport;
use App\Models\BaseModel;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'location', 'city', 'province', 'start_date', 'end_date', 'extended_end_date', 'contract_value', 'owner_name', 'description', 'status', 'progress_planned', 'progress_actual', 'created_by'])]
class Project extends BaseModel
{
    use HasFactory;

    protected $table = 'projects';

    protected static function newFactory(): ProjectFactory
    {
        return ProjectFactory::new();
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'extended_end_date' => 'date',
            'contract_value' => 'decimal:2',
            'progress_planned' => 'decimal:2',
            'progress_actual' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'project_id');
    }

    /**
     * Get users assigned to this project via project_user pivot table
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')
            ->withPivot('role', 'notes')
            ->withTimestamps();
    }
}
