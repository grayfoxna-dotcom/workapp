<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'legacy_source_id',
    'code',
    'name',
    'description',
    'image',
    'duration',
    'status',
    'is_approved',
    'progress',
    'project_group',
    'construction_type',
    'construction_level',
    'investment_type',
    'province_id',
    'ward_id',
    'street_address',
    'start_date',
    'end_date',
    'budget',
    'total_investment',
    'disbursed_amount',
    'project_date',
    'manager_id',
])]
class Project extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'decimal:2',
            'total_investment' => 'decimal:2',
            'disbursed_amount' => 'decimal:2',
            'project_date' => 'date',
            'is_approved' => 'boolean',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('project_role');
    }
}
