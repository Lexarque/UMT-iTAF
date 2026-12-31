<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Repositories\Eloquent;

use App\Domains\AdminSupport\Models\ReferenceOption;
use App\Domains\AdminSupport\Repositories\Contracts\ReferenceOptionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class EloquentReferenceOptionRepository implements ReferenceOptionRepositoryInterface
{
    public function listByCategory(?string $categoryCode = null, bool $onlyActive = false): Collection
    {
        return ReferenceOption::query()
            ->when($categoryCode !== null && $categoryCode !== '', fn ($query) => $query->where('category_code', $categoryCode))
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('category_code')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    public function paginateByCategory(?string $categoryCode = null, bool $onlyActive = false, int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        $trimmed = $search !== null ? trim($search) : '';

        return ReferenceOption::query()
            ->when($categoryCode !== null && $categoryCode !== '', fn ($query) => $query->where('category_code', $categoryCode))
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->when($trimmed !== '', static function ($query) use ($trimmed): void {
                $like = "%{$trimmed}%";
                $query->where(static function ($nested) use ($like): void {
                    $nested->where('code', 'like', $like)
                        ->orWhere('label_bm', 'like', $like)
                        ->orWhere('category_code', 'like', $like);
                });
            })
            ->orderBy('category_code')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?ReferenceOption
    {
        return ReferenceOption::query()->find($id);
    }

    public function existsActiveCode(string $categoryCode, string $code, ?int $ignoreId = null): bool
    {
        return ReferenceOption::query()
            ->where('category_code', $categoryCode)
            ->where('code', $code)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function create(array $attributes): ReferenceOption
    {
        return ReferenceOption::query()->create($attributes);
    }

    public function update(ReferenceOption $option, array $attributes): ReferenceOption
    {
        $option->update($attributes);

        return $option->refresh();
    }

    public function delete(ReferenceOption $option): void
    {
        $option->delete();
    }
}
