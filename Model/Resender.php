<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\AddressFactory;
use Magento\Framework\Mail\EmailMessageInterfaceFactory;
use Magento\Framework\Mail\MimeInterface;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use Magento\Framework\Mail\MimePartInterfaceFactory;
use Magento\Framework\Mail\TransportInterfaceFactory;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Sends a logged message again: same From, subject and stored body, to the original To addresses.
 * Built with the same factories and arguments as TransportBuilder::prepareMessage().
 */
class Resender
{
    /** @var Config */
    private $config;

    /** @var LogResource */
    private $resource;

    /** @var CaptureContext */
    private $context;

    /** @var EmailMessageInterfaceFactory */
    private $emailMessageFactory;

    /** @var MimeMessageInterfaceFactory */
    private $mimeMessageFactory;

    /** @var MimePartInterfaceFactory */
    private $mimePartFactory;

    /** @var AddressFactory */
    private $addressFactory;

    /** @var TransportInterfaceFactory */
    private $transportFactory;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        LogResource $resource,
        CaptureContext $context,
        EmailMessageInterfaceFactory $emailMessageFactory,
        MimeMessageInterfaceFactory $mimeMessageFactory,
        MimePartInterfaceFactory $mimePartFactory,
        AddressFactory $addressFactory,
        TransportInterfaceFactory $transportFactory,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->context = $context;
        $this->emailMessageFactory = $emailMessageFactory;
        $this->mimeMessageFactory = $mimeMessageFactory;
        $this->mimePartFactory = $mimePartFactory;
        $this->addressFactory = $addressFactory;
        $this->transportFactory = $transportFactory;
        $this->logger = $logger;
    }

    /**
     * @param array<string, mixed> $row
     */
    public function canResend(array $row): bool
    {
        return $this->config->isEnabled()
            && $this->config->isResendEnabled()
            && isset($row['body']) && (string)$row['body'] !== ''
            && $this->getRecipients($row) !== [];
    }

    /**
     * @param array<string, mixed> $row
     * @return string[]
     */
    public function getRecipients(array $row): array
    {
        $result = [];
        foreach (explode(',', (string)($row['recipients'] ?? '')) as $email) {
            $email = trim($email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result[] = $email;
            }
        }
        return array_values(array_unique($result));
    }

    /**
     * @return int ID of the new log row, or 0 when it could not be found
     * @throws LocalizedException
     */
    public function resend(int $logId): int
    {
        $row = $this->resource->loadRow($logId);
        if ($row === null) {
            throw new LocalizedException(__('This log entry no longer exists.'));
        }
        if (!$this->canResend($row)) {
            throw new LocalizedException(
                __('This email cannot be resent. Resend must be enabled and the message body must be stored.')
            );
        }
        $storeId = isset($row['store_id']) && $row['store_id'] !== null ? (int)$row['store_id'] : null;
        if ($this->config->isSendingDisabled($storeId) || $this->config->isSendingDisabled()) {
            throw new LocalizedException(
                __('Email sending is disabled (Stores > Configuration > Advanced > System > Mail Sending Settings).')
            );
        }

        $to = [];
        foreach ($this->getRecipients($row) as $email) {
            $to[] = $this->addressFactory->create(['email' => $email, 'name' => null]);
        }
        $messageData = [
            'body' => $this->mimeMessageFactory->create([
                'parts' => [
                    $this->mimePartFactory->create([
                        'content' => (string)$row['body'],
                        'type' => (string)$row['body_type'] === 'html' ? MimeInterface::TYPE_HTML : MimeInterface::TYPE_TEXT,
                    ]),
                ],
            ]),
            'to' => $to,
            'subject' => (string)$row['subject'],
        ];
        $sender = trim((string)$row['sender']);
        if ($sender !== '' && filter_var($sender, FILTER_VALIDATE_EMAIL)) {
            $messageData['from'] = [$this->addressFactory->create(['email' => $sender, 'name' => null])];
        }

        $message = $this->emailMessageFactory->create($messageData);
        $transport = $this->transportFactory->create(['message' => $message]);
        $this->context->attachToTransport($transport, [
            'template_id' => (string)$row['template_id'],
            'store_id' => $storeId,
            'order_id' => $row['order_id'],
            'order_increment_id' => $row['order_increment_id'],
            'resent_from' => $logId,
        ]);
        try {
            $transport->sendMessage();
        } catch (\Throwable $e) {
            $this->logger->error('Resend of email log #' . $logId . ' failed: ' . $e->getMessage());
            throw new LocalizedException(__('The email could not be sent: %1', $e->getMessage()));
        }
        return $this->resource->findLatestResend($logId);
    }
}
