<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $table = 'rooms';

    /** @var list<string> */
    protected $fillable = [
        'building_id',
        'owner_unit_id',
        'room_code',
        'room_name',
        'room_type',
        'capacity',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Building, $this> */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'building_id');
    }

    /** @return BelongsTo<AcademicUnit, $this> */
    public function ownerUnit(): BelongsTo
    {
        return $this->belongsTo(AcademicUnit::class, 'owner_unit_id');
    }
}
