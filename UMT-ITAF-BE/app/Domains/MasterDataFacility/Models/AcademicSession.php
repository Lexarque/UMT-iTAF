<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicSession extends Model
{
    use SoftDeletes;

    protected $table = 'academic_sessions';

    /** @var list<string> */
    protected $fillable = [
        'session_code',
        'name',
        'session_year',
        'semester',
        'academic_level',
        'cohort_sequence',
        'source',
        'start_date',
        'end_date',
        'is_current',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cohort_sequence' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
