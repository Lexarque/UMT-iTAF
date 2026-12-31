<?php

declare(strict_types=1);

namespace App\Shared\Adapters\Contracts;

/**
 * Outgoing SMTP mailer adapter for queued notifications and support reports (FR-CO-04, FR-SUP-01).
 */
interface MailerAdapterInterface
{
    public function sendQueuedMail(string $recipient, string $subject, string $body): void;
}
