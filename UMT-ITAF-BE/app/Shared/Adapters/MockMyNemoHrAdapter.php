<?php

declare(strict_types=1);

namespace App\Shared\Adapters;

use App\Shared\Adapters\Contracts\MyNemoHrAdapterInterface;

/**
 * Synthetic mock adapter returning empty anonymized arrays until Pusat Digital (PED) provides live credentials.
 */
final class MockMyNemoHrAdapter implements MyNemoHrAdapterInterface
{
    public function fetchAcademicSessions(): array
    {
        return [];
    }

    public function fetchCourses(): array
    {
        return [];
    }

    public function fetchStaffProfiles(): array
    {
        return [];
    }

    public function fetchEnrollmentHistories(): array
    {
        return [];
    }
}
