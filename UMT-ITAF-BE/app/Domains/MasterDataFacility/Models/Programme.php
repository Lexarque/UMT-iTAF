<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Programme extends Model
{
    use SoftDeletes;

    protected $table = 'programmes';

    /** @var list<string> */
    protected $fillable = [
        'unit_id',
        'department_unit_id',
        'program_code',
        'name_ms',
        'name_en',
        'academic_level',
        'study_duration_long_semesters',
        'study_duration_short_semesters',
        'study_duration_years',
        'status',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'study_duration_long_semesters' => 'integer',
            'study_duration_short_semesters' => 'integer',
            'study_duration_years' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<AcademicUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(AcademicUnit::class, 'unit_id');
    }

    /** @return BelongsTo<AcademicUnit, $this> */
    public function departmentUnit(): BelongsTo
    {
        return $this->belongsTo(AcademicUnit::class, 'department_unit_id');
    }

    /** @return HasOne<AccreditationProfile, $this> */
    public function latestAccreditation(): HasOne
    {
        return $this->hasOne(AccreditationProfile::class, 'programme_id')->latestOfMany('id');
    }
}
