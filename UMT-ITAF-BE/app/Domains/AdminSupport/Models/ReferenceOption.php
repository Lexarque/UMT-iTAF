<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Editable dropdown lookup replacing the legacy catch-all dropdown_options table (FR-AD-03).
 */
class ReferenceOption extends Model
{
    use SoftDeletes;

    protected $table = 'reference_options';

    /** @var list<string> */
    protected $fillable = [
        'category_code',
        'code',
        'label_bm',
        'sort_order',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
