<?php

declare(strict_types=1);

namespace App\Shared\Adapters\Contracts;

/**
 * Bahasa Melayu PDF appointment letter (Surat Pelantikan) adapter (UC-06, FR-WK-02).
 */
interface PdfLetterAdapterInterface
{
    /**
     * @param  array<string, mixed>  $letterData
     * @return string Relative storage path of the generated PDF file.
     */
    public function generateAppointmentLetter(array $letterData): string;
}
