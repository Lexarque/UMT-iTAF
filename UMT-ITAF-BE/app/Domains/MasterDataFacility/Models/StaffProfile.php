<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffProfile extends Model
{
    use SoftDeletes;

    protected $table = 'staff_profiles';

    /** @var list<string> */
    protected $fillable = [
        'staff_num',
        'ic_num',
        'unit_id',
        'programme_id',
        'full_name',
        'email',
        'phone_num',
        'employment_type',
        'academic_position',
        'admin_position',
        'expertise_area',
        'service_start_date',
        'retirement_date',
        'baseline_teaching_hours',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'service_start_date' => 'date',
            'retirement_date' => 'date',
            'baseline_teaching_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<AcademicUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(AcademicUnit::class, 'unit_id');
    }

    /** @return BelongsTo<Programme, $this> */
    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }
}
