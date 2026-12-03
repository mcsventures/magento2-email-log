<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Plugin;

use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Sales\Api\Data\OrderInterface;
use Mconnect\EmailLog\Model\CaptureContext;
use Mconnect\EmailLog\Model\Config;
use Mconnect\EmailLog\Model\MessageReader;
use Mconnect\EmailLog\Model\Recorder;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Remembers the template ID, store and order of the email being built, and hands them to the
 * transport that getTransport() returns. TransportBuilder clears its own state in getTransport().
 */
class TransportBuilderPlugin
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
     * @param TransportBuilder $subject
     * @param mixed $templateIdentifier
     * @return null
     */
    public function beforeSetTemplateIdentifier(TransportBuilder $subject, $templateIdentifier)
    {
        if ($this->config->isEnabled() && (is_string($templateIdentifier) || is_int($templateIdentifier))) {
            $this->context->addBuilderData($subject, ['template_id' => (string)$templateIdentifier]);
        }
        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param mixed $templateVars
     * @return null
     */
    public function beforeSetTemplateVars(TransportBuilder $subject, $templateVars)
    {
        if (!$this->config->isEnabled() || !is_array($templateVars)) {
            return null;
        }
        try {
            $data = ['order_id' => null, 'order_increment_id' => null];
            $order = $templateVars['order'] ?? null;
            if ($order instanceof OrderInterface) {
                $data['order_id'] = (int)$order->getEntityId() ?: null;
                $data['order_increment_id'] = (string)$order->getIncrementId() ?: null;
            } elseif (isset($templateVars['order_id']) && is_numeric($templateVars['order_id'])) {
                $data['order_id'] = (int)$templateVars['order_id'] ?: null;
            }
            $this->context->addBuilderData($subject, $data);
        } catch (\Throwable $e) {
            $this->logger->error('Email log could not read template vars: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param mixed $templateOptions
     * @return null
     */
    public function beforeSetTemplateOptions(TransportBuilder $subject, $templateOptions)
    {
        if ($this->config->isEnabled() && is_array($templateOptions) && isset($templateOptions['store'])
            && is_numeric($templateOptions['store'])
        ) {
            $this->context->addBuilderData($subject, ['store_id' => (int)$templateOptions['store']]);
        }
        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundGetTransport(TransportBuilder $subject, callable $proceed)
    {
        try {
            $transport = $proceed();
        } catch (\Throwable $e) {
            $this->context->takeBuilderData($subject);
            throw $e;
        }
        $data = $this->context->takeBuilderData($subject);
        if (!is_object($transport) || !$this->config->isEnabled()) {
            return $transport;
        }
        try {
            if ($this->config->isSendingDisabled()) {
                // The core EmailDisable plugin wraps ours on sendMessage() and skips it, so record it here.
                $message = method_exists($transport, 'getMessage') ? $transport->getMessage() : null;
                $this->recorder->record(
                    $this->reader->read($message, $this->config->isBodyEnabled()),
                    $data,
                    LogResource::STATUS_DISABLED,
                    'Not sent: Disable Email Communications is set to Yes for this store view.'
                );
                $data['logged'] = true;
            }
            $this->context->attachToTransport($transport, $data);
        } catch (\Throwable $e) {
            $this->logger->error('Email log could not prepare transport data: ' . $e->getMessage());
        }
        return $transport;
    }
}
