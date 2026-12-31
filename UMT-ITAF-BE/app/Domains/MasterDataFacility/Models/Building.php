<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Building extends Model
{
    use SoftDeletes;

    protected $table = 'buildings';

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'owner_unit_id',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<AcademicUnit, $this> */
    public function ownerUnit(): BelongsTo
    {
        return $this->belongsTo(AcademicUnit::class, 'owner_unit_id');
    }
}
