<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;

    protected $table = 'courses';

    /** @var list<string> */
    protected $fillable = [
        'unit_id',
        'programme_id',
        'first_offered_session_id',
        'course_code',
        'title_ms',
        'title_en',
        'credit_hours',
        'theory_credits',
        'practical_credits',
        'course_classification',
        'exam_hours',
        'is_university_course',
        'senate_reference',
        'status',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'credit_hours' => 'decimal:2',
            'theory_credits' => 'integer',
            'practical_credits' => 'integer',
            'exam_hours' => 'decimal:2',
            'is_university_course' => 'boolean',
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

    /** @return BelongsTo<AcademicSession, $this> */
    public function firstOfferedSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'first_offered_session_id');
    }
}
