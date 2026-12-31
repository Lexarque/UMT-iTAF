<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccreditationProfile extends Model
{
    protected $table = 'accreditation_profiles';

    /** @var list<string> */
    protected $fillable = [
        'programme_id',
        'accreditation_ref',
        'accreditation_body',
        'accreditation_level',
        'valid_from',
        'valid_until',
        'estimated_reaudit_date',
        'remarks',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_until' => 'date',
            'estimated_reaudit_date' => 'date',
        ];
    }

    /** @return BelongsTo<Programme, $this> */
    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }
}
