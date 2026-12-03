<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Plugin;

use Magento\Framework\Mail\TransportInterface;
use Mconnect\EmailLog\Model\CaptureContext;
use Mconnect\EmailLog\Model\Config;
use Mconnect\EmailLog\Model\MessageReader;
use Mconnect\EmailLog\Model\Recorder;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Logs each sendMessage() call as sent or failed. A failure is rethrown unchanged, so the
 * calling code (order emails, contact form, password reset) behaves exactly as without the module.
 */
class TransportPlugin
{
    /** @var Config */
    private $config;

    /** @var CaptureContext */
    private $context;

    /** @var MessageReader */
    private $reader;

    /** @var Recorder */
    private $recorder;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        CaptureContext $context,
        MessageReader $reader,
        Recorder $recorder,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->context = $context;
        $this->reader = $reader;
        $this->recorder = $recorder;
        $this->logger = $logger;
    }

    /**
     * @param TransportInterface $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundSendMessage(TransportInterface $subject, callable $proceed)
    {
        if (!$this->config->isEnabled()) {
            return $proceed();
        }
        $data = $this->context->takeTransportData($subject);
        if (!empty($data['logged'])) {
            return $proceed();
        }

        $snapshot = [];
        try {
            $snapshot = $this->reader->read($subject->getMessage(), $this->config->isBodyEnabled());
        } catch (\Throwable $e) {
            $this->logger->error('Email log could not read the message: ' . $e->getMessage());
        }

        try {
            $result = $proceed();
        } catch (\Throwable $e) {
            $this->recorder->record($snapshot, $data, LogResource::STATUS_FAILED, $this->describe($e));
            throw $e;
        }

        $disabled = false;
        try {
            $disabled = $this->config->isSendingDisabled();
        } catch (\Throwable $e) {
            $disabled = false;
        }
        if ($disabled) {
            $this->recorder->record(
                $snapshot,
                $data,
                LogResource::STATUS_DISABLED,
                'Not sent: Disable Email Communications is set to Yes for this store view.'
            );
        } else {
            $this->recorder->record($snapshot, $data, LogResource::STATUS_SENT);
        }
        return $result;
    }

    /**
     * Joins the exception message with its previous messages, where the mail server reply usually is.
     */
    private function describe(\Throwable $e): string
    {
        $parts = [];
        $current = $e;
        $depth = 0;
        while ($current !== null && $depth < 5) {
            $message = trim($current->getMessage());
            if ($message !== '' && !in_array($message, $parts, true)) {
                $parts[] = $message;
            }
            $current = $current->getPrevious();
            $depth++;
        }
        return $parts ? implode(' | ', $parts) : get_class($e);
    }
}
