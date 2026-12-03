<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\ViewModel;

use Magento\Email\Model\Template\Config as TemplateConfig;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;

/**
 * Shared display helpers for the grid, the view page and the order tab.
 */
class Formatter implements ArgumentInterface
{
    /** @var TimezoneInterface */
    private $timezone;

    /** @var TemplateConfig */
    private $templateConfig;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var array<string, string> */
    private $labels = [];

    public function __construct(
        TimezoneInterface $timezone,
        TemplateConfig $templateConfig,
        StoreManagerInterface $storeManager
    ) {
        $this->timezone = $timezone;
        $this->templateConfig = $templateConfig;
        $this->storeManager = $storeManager;
    }

    public function formatDate(?string $createdAtUtc): string
    {
        if (!$createdAtUtc) {
            return '';
        }
        try {
            return (string)$this->timezone->formatDateTime(
                new \DateTime($createdAtUtc, new \DateTimeZone('UTC')),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            );
        } catch (\Throwable $e) {
            return $createdAtUtc . ' UTC';
        }
    }

    public function getStatusLabel(int $status): string
    {
        switch ($status) {
            case LogResource::STATUS_SENT:
                return (string)__('Sent');
            case LogResource::STATUS_FAILED:
                return (string)__('Failed');
            case LogResource::STATUS_DISABLED:
                return (string)__('Not sent: email disabled');
            default:
                return (string)__('Unknown');
        }
    }

    /**
     * CSS class from the core admin grid severity styles.
     */
    public function getStatusClass(int $status): string
    {
        switch ($status) {
            case LogResource::STATUS_SENT:
                return 'grid-severity-notice';
            case LogResource::STATUS_FAILED:
                return 'grid-severity-critical';
            default:
                return 'grid-severity-major';
        }
    }

    /**
     * @return array<string, string> status value => label, '' = all
     */
    public function getStatusOptions(): array
    {
        return [
            '' => (string)__('All'),
            (string)LogResource::STATUS_SENT => $this->getStatusLabel(LogResource::STATUS_SENT),
            (string)LogResource::STATUS_FAILED => $this->getStatusLabel(LogResource::STATUS_FAILED),
            (string)LogResource::STATUS_DISABLED => $this->getStatusLabel(LogResource::STATUS_DISABLED),
        ];
    }

    /**
     * Template label from email_templates.xml when the ID is a file template; numeric IDs are custom templates.
     */
    public function getTemplateLabel(?string $templateId): string
    {
        $templateId = (string)$templateId;
        if ($templateId === '') {
            return '';
        }
        if (!isset($this->labels[$templateId])) {
            if (ctype_digit($templateId)) {
                $this->labels[$templateId] = (string)__('Custom template #%1', $templateId);
            } else {
                try {
                    $this->labels[$templateId] = (string)$this->templateConfig->getTemplateLabel($templateId);
                } catch (\Throwable $e) {
                    $this->labels[$templateId] = $templateId;
                }
            }
        }
        return $this->labels[$templateId];
    }

    /**
     * @param mixed $storeId
     */
    public function getStoreName($storeId): string
    {
        if ($storeId === null || $storeId === '') {
            return '';
        }
        try {
            return (string)$this->storeManager->getStore((int)$storeId)->getName();
        } catch (\Throwable $e) {
            return (string)$storeId;
        }
    }
}
