<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicUnit extends Model
{
    use SoftDeletes;

    protected $table = 'academic_units';

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name_ms',
        'name_en',
        'description',
        'unit_type',
        'parent_unit_id',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<self, $this> */
    public function parentUnit(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_unit_id');
    }
}
