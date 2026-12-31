<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GenerateInsightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'unit_id' => ['nullable', 'integer', 'exists:academic_units,id'],
            'role_scope' => ['nullable', 'string', 'in:ADMIN,DEAN,PROGRAMME_HEAD,PPPA,PPH,PENDAFTAR,LECTURER'],
        ];
    }
}
