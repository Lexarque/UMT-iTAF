<?php

declare(strict_types=1);

namespace App\Shared\Adapters\Contracts;

/**
 * Inbound sync adapter for MyNemo and Central HR systems (UC-09, FR-API-01, NFR-08).
 */
interface MyNemoHrAdapterInterface
{
    public const TIMEOUT_SECONDS = 10;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAcademicSessions(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchCourses(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchStaffProfiles(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchEnrollmentHistories(): array;
}
