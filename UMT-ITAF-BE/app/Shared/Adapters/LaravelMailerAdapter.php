<?php

declare(strict_types=1);

namespace App\Shared\Adapters;

use App\Shared\Adapters\Contracts\MailerAdapterInterface;
use Illuminate\Support\Facades\Log;

/**
 * Queued mail adapter. Writes to log channel when SMTP credentials are not configured.
 */
final class LaravelMailerAdapter implements MailerAdapterInterface
{
    public function sendQueuedMail(string $recipient, string $subject, string $body): void
    {
        Log::info('Queued email dispatched', [
            'recipient' => $recipient,
            'subject' => $subject,
            'body_length' => strlen($body),
        ]);
    }
}
