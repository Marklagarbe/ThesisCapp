<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Phase extends Model
{
    protected $fillable = ['department_id', 'name', 'description', 'position'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('position');
    }

    public static function workflowForDepartment(int $departmentId): Collection
    {
        $departmentPhases = static::with('milestones')
            ->where('department_id', $departmentId)
            ->orderBy('position')
            ->get();

        return $departmentPhases->isNotEmpty()
            ? $departmentPhases
            : static::with('milestones')->whereNull('department_id')->orderBy('position')->get();
    }
}
