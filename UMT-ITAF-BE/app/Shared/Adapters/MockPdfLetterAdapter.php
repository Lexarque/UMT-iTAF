<?php

declare(strict_types=1);

namespace App\Shared\Adapters;

use App\Shared\Adapters\Contracts\PdfLetterAdapterInterface;

/**
 * Mock PDF generator returning a deterministic placeholder path for prototype & automated tests.
 */
final class MockPdfLetterAdapter implements PdfLetterAdapterInterface
{
    public function generateAppointmentLetter(array $letterData): string
    {
        $letterNum = (string) ($letterData['letter_num'] ?? 'DRAFT');
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $letterNum) ?? 'DRAFT';

        return "appointment-letters/{$safeName}.pdf";
    }
}
