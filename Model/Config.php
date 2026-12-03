<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Module settings are global. Only the core "Disable Email Communications" flag is read per store.
 */
class Config
{
    private const PREFIX = 'mconnect_email_log/';
    public const XML_PATH_SMTP_DISABLE = 'system/smtp/disable';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/enabled');
    }

    public function getRetentionDays(): int
    {
        return $this->positiveInt('general/retention_days', 60);
    }

    public function isBodyEnabled(): bool
    {
        return $this->isEnabled() && $this->scopeConfig->isSetFlag(self::PREFIX . 'body/enabled');
    }

    public function getBodyRetentionDays(): int
    {
        return $this->positiveInt('body/retention_days', 14);
    }

    public function isResendEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'resend/enabled');
    }

    public function isNoticeEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'notice/enabled');
    }

    /**
     * Same check as the core EmailDisable plugin: store scope, current store when $storeId is null.
     */
    public function isSendingDisabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SMTP_DISABLE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isSendingDisabledByDefault(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SMTP_DISABLE);
    }

    private function positiveInt(string $path, int $default): int
    {
        $value = (int)$this->scopeConfig->getValue(self::PREFIX . $path);
        return $value > 0 ? $value : $default;
    }
}
