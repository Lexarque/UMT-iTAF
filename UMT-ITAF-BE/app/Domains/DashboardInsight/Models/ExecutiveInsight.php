<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Stores generated AI or rule-based fallback executive summaries (UC-07, NFR-08).
 *
 * @property int $id
 * @property int $academic_session_id
 * @property int|null $unit_id
 * @property string $role_scope
 * @property string $risk_level
 * @property string $ai_summary
 * @property array<int, string>|null $recommendations
 * @property bool $is_fallback
 * @property Carbon|null $generated_at
 */
class ExecutiveInsight extends Model
{
    protected $table = 'executive_insights';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'academic_session_id',
        'unit_id',
        'role_scope',
        'risk_level',
        'ai_summary',
        'recommendations',
        'is_fallback',
        'generated_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'academic_session_id' => 'integer',
            'unit_id' => 'integer',
            'recommendations' => 'array',
            'is_fallback' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }
}
