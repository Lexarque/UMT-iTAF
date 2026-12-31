<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Resources;

use App\Domains\AdminSupport\Models\ReferenceOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ReferenceOption
 */
final class ReferenceOptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_code' => $this->category_code,
            'code' => $this->code,
            'label_bm' => $this->label_bm,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
