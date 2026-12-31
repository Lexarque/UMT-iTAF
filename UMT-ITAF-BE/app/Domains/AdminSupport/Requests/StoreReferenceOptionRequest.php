<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreReferenceOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'category_code' => ['required', 'string', 'max:60'],
            'code' => ['required', 'string', 'max:60'],
            'label_bm' => ['required', 'string', 'max:150'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
