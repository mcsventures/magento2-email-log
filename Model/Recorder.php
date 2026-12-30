<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model;

use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Writes one row per email. Never throws: a logging problem must not change how mail is sent.
 */
class Recorder
{
    /** @var LogResource */
    private $resource;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(LogResource $resource, LoggerInterface $logger)
    {
        $this->resource = $resource;
        $this->logger = $logger;
    }

    /**
     * @param array<string, mixed> $message Output of MessageReader::read()
     * @param array<string, mixed> $context Template data from CaptureContext
     */
    public function record(array $message, array $context, int $status, ?string $error = null): int
    {
        try {
            $recipients = isset($message['recipients']) && is_array($message['recipients']) ? $message['recipients'] : [];
            if ($this->isSensitive((string)($context['template_id'] ?? ''), $message)) {
                $message['body'] = null;
            }
            $row = [
                'created_at' => gmdate('Y-m-d H:i:s'),
                'status' => $status,
                'to_email' => $this->cut($recipients ? (string)$recipients[0] : '', 255),
                'recipients' => $recipients ? implode(', ', $recipients) : null,
                'cc' => !empty($message['cc']) ? implode(', ', $message['cc']) : null,
                'bcc' => !empty($message['bcc']) ? implode(', ', $message['bcc']) : null,
                'sender' => $this->cut((string)($message['sender'] ?? ''), 255),
                'subject' => $this->cut((string)($message['subject'] ?? ''), 512),
                'template_id' => $this->cut((string)($context['template_id'] ?? ''), 255),
                'store_id' => isset($context['store_id']) ? (int)$context['store_id'] : null,
                'order_id' => !empty($context['order_id']) ? (int)$context['order_id'] : null,
                'order_increment_id' => !empty($context['order_increment_id'])
                    ? $this->cut((string)$context['order_increment_id'], 50) : null,
                'error_message' => $error !== null ? $this->cut($error, 4000) : null,
                'body_type' => isset($message['body']) && $message['body'] !== null ? (string)$message['body_type'] : '',
                'body' => $message['body'] ?? null,
                'resent_from' => !empty($context['resent_from']) ? (int)$context['resent_from'] : null,
            ];
            return $this->resource->addRow($row);
        } catch (\Throwable $e) {
            $this->logger->error('Could not write email log row: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Password reset, set-password, account confirmation and two-factor setup emails carry one-time links. Their body
     * is never stored, so it can't be read in the admin or sent again with Resend.
     *
     * @param array<string, mixed> $message
     */
    private function isSensitive(string $templateId, array $message): bool
    {
        if (preg_match('/password|forgot|reset|confirm|token|^tfa_|identity_verify/i', $templateId)) {
            return true;
        }
        $body = isset($message['body']) ? (string)$message['body'] : '';
        return $body !== '' && (bool)preg_match(
            '#/(resetpassword|createpassword|confirm|tfat)/|[?&](token|key)=[A-Za-z0-9]{16,}|[?&;]tfat=#i',
            $body
        );
    }

    private function cut(string $value, int $length): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $length, 'UTF-8');
        }
        return substr($value, 0, $length);
    }
}
