<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model;

/**
 * Reads recipients, sender, subject and (optionally) the body from a mail message.
 * Works with Magento\Framework\Mail\EmailMessageInterface and checks every method,
 * because third-party transports may return other MessageInterface implementations.
 */
class MessageReader
{
    public const MAX_BODY_BYTES = 1048576;

    /**
     * @param object|null $message
     * @return array<string, mixed>
     */
    public function read($message, bool $withBody): array
    {
        $result = [
            'recipients' => [],
            'cc' => [],
            'bcc' => [],
            'sender' => '',
            'subject' => '',
            'body' => null,
            'body_type' => '',
        ];
        if (!is_object($message)) {
            return $result;
        }
        $result['recipients'] = $this->addresses($message, 'getTo');
        $result['cc'] = $this->addresses($message, 'getCc');
        $result['bcc'] = $this->addresses($message, 'getBcc');
        $from = $this->addresses($message, 'getFrom');
        $result['sender'] = $from ? $from[0] : '';
        try {
            if (method_exists($message, 'getSubject')) {
                $result['subject'] = (string)$message->getSubject();
            }
        } catch (\Throwable $e) {
            $result['subject'] = '';
        }
        if ($withBody) {
            $body = $this->body($message);
            if ($body !== null && $body[0] !== '' && strlen($body[0]) <= self::MAX_BODY_BYTES) {
                $result['body'] = $body[0];
                $result['body_type'] = $body[1];
            }
        }
        return $result;
    }

    /**
     * @param object $message
     * @return string[]
     */
    private function addresses($message, string $method): array
    {
        if (!method_exists($message, $method)) {
            return [];
        }
        try {
            $list = $message->$method();
        } catch (\Throwable $e) {
            return [];
        }
        if (!is_array($list)) {
            return [];
        }
        $emails = [];
        foreach ($list as $address) {
            if (is_object($address) && method_exists($address, 'getEmail')) {
                $email = trim((string)$address->getEmail());
            } elseif (is_string($address)) {
                $email = trim($address);
            } else {
                continue;
            }
            if ($email !== '') {
                $emails[] = $email;
            }
        }
        return array_values(array_unique($emails));
    }

    /**
     * @param object $message
     * @return array{0: string, 1: string}|null [content, 'html'|'text']
     */
    private function body($message): ?array
    {
        try {
            // Magento 2.4.7 and later: Symfony Mime message.
            if (method_exists($message, 'getSymfonyMessage')) {
                $symfonyMessage = $message->getSymfonyMessage();
                if (is_object($symfonyMessage) && method_exists($symfonyMessage, 'getBody')) {
                    return $this->fromSymfonyPart($symfonyMessage->getBody());
                }
                return null;
            }
            // Magento 2.4.4 to 2.4.6: Laminas based MimeMessage with MimePartInterface parts.
            if (method_exists($message, 'getMessageBody')) {
                $mime = $message->getMessageBody();
                if (is_object($mime) && method_exists($mime, 'getParts')) {
                    foreach ($mime->getParts() as $part) {
                        if (is_object($part) && method_exists($part, 'getRawContent')) {
                            $type = method_exists($part, 'getType') ? (string)$part->getType() : '';
                            return [(string)$part->getRawContent(), stripos($type, 'html') !== false ? 'html' : 'text'];
                        }
                    }
                }
            }
            if (method_exists($message, 'getBodyText')) {
                return [(string)$message->getBodyText(), 'text'];
            }
        } catch (\Throwable $e) {
            return null;
        }
        return null;
    }

    /**
     * Picks the HTML part, else the plain text part. Attachments (DataPart) are skipped.
     *
     * @param mixed $part
     * @return array{0: string, 1: string}|null
     */
    private function fromSymfonyPart($part): ?array
    {
        if ($part instanceof \Symfony\Component\Mime\Part\DataPart) {
            return null;
        }
        if ($part instanceof \Symfony\Component\Mime\Part\TextPart) {
            $subtype = strtolower((string)$part->getMediaSubtype());
            return [(string)$part->getBody(), $subtype === 'html' ? 'html' : 'text'];
        }
        if ($part instanceof \Symfony\Component\Mime\Part\AbstractMultipartPart) {
            $text = null;
            foreach ($part->getParts() as $child) {
                $found = $this->fromSymfonyPart($child);
                if ($found === null) {
                    continue;
                }
                if ($found[1] === 'html') {
                    return $found;
                }
                if ($text === null) {
                    $text = $found;
                }
            }
            return $text;
        }
        return null;
    }
}
