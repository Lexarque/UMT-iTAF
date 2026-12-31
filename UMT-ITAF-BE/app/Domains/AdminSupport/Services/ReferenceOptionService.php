<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Services;

use App\Domains\AdminSupport\Models\ReferenceOption;
use App\Domains\AdminSupport\Repositories\Contracts\ReferenceOptionRepositoryInterface;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReferenceOptionService
{
    public function __construct(
        private readonly ReferenceOptionRepositoryInterface $repository,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @return Collection<int, ReferenceOption>
     */
    public function list(?string $categoryCode = null, bool $onlyActive = false): Collection
    {
        return $this->repository->listByCategory($categoryCode, $onlyActive);
    }

    /**
     * @return LengthAwarePaginator<int, ReferenceOption>
     */
    public function paginate(?string $categoryCode = null, bool $onlyActive = false, int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->repository->paginateByCategory($categoryCode, $onlyActive, max(1, min($perPage, 100)), $search);
    }

    /**
     * @param  array{category_code: string, code: string, label_bm: string, sort_order?: int, is_active?: bool}  $data
     */
    public function create(array $data, ?int $actorId = null, ?string $ipAddress = null): ReferenceOption
    {
        $categoryCode = strtoupper(trim($data['category_code']));
        $code = strtoupper(trim($data['code']));

        if ($this->repository->existsActiveCode($categoryCode, $code)) {
            throw ValidationException::withMessages([
                'code' => ['This option code already exists in the selected category.'],
            ]);
        }

        return DB::transaction(function () use ($data, $categoryCode, $code, $actorId, $ipAddress): ReferenceOption {
            $option = $this->repository->create([
                'category_code' => $categoryCode,
                'code' => $code,
                'label_bm' => trim($data['label_bm']),
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Create,
                entityType: 'reference_options',
                entityId: (int) $option->getKey(),
                newValues: $option->toArray(),
                ipAddress: $ipAddress,
            );

            return $option;
        });
    }

    /**
     * @param  array{category_code?: string, code?: string, label_bm?: string, sort_order?: int, is_active?: bool}  $data
     */
    public function update(ReferenceOption $option, array $data, ?int $actorId = null, ?string $ipAddress = null): ReferenceOption
    {
        $categoryCode = isset($data['category_code']) ? strtoupper(trim($data['category_code'])) : (string) $option->category_code;
        $code = isset($data['code']) ? strtoupper(trim($data['code'])) : (string) $option->code;

        if ($this->repository->existsActiveCode($categoryCode, $code, (int) $option->getKey())) {
            throw ValidationException::withMessages([
                'code' => ['This option code already exists in the selected category.'],
            ]);
        }

        $payload = [
            'category_code' => $categoryCode,
            'code' => $code,
            'label_bm' => isset($data['label_bm']) ? trim($data['label_bm']) : (string) $option->label_bm,
            'sort_order' => $data['sort_order'] ?? (int) $option->sort_order,
            'is_active' => $data['is_active'] ?? (bool) $option->is_active,
        ];

        return DB::transaction(function () use ($option, $payload, $actorId, $ipAddress): ReferenceOption {
            $old = $option->toArray();
            $updated = $this->repository->update($option, $payload);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Update,
                entityType: 'reference_options',
                entityId: (int) $updated->getKey(),
                oldValues: $old,
                newValues: $updated->toArray(),
                ipAddress: $ipAddress,
            );

            return $updated;
        });
    }

    public function delete(ReferenceOption $option, ?int $actorId = null, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($option, $actorId, $ipAddress): void {
            $old = $option->toArray();
            $id = (int) $option->getKey();
            $this->repository->delete($option);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'reference_options',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ipAddress,
            );
        });
    }
}
