<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Repositories\Contracts;

use App\Domains\AdminSupport\Models\ReferenceOption;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ReferenceOptionRepositoryInterface
{
    /**
     * @return Collection<int, ReferenceOption>
     */
    public function listByCategory(?string $categoryCode = null, bool $onlyActive = false): Collection;

    /**
     * @return LengthAwarePaginator<int, ReferenceOption>
     */
    public function paginateByCategory(?string $categoryCode = null, bool $onlyActive = false, int $perPage = 15, ?string $search = null): LengthAwarePaginator;

    public function findById(int $id): ?ReferenceOption;

    public function existsActiveCode(string $categoryCode, string $code, ?int $ignoreId = null): bool;

    /**
     * @param  array{category_code: string, code: string, label_bm: string, sort_order: int, is_active: bool}  $attributes
     */
    public function create(array $attributes): ReferenceOption;

    /**
     * @param  array{category_code?: string, code?: string, label_bm?: string, sort_order?: int, is_active?: bool}  $attributes
     */
    public function update(ReferenceOption $option, array $attributes): ReferenceOption;

    public function delete(ReferenceOption $option): void;
}
