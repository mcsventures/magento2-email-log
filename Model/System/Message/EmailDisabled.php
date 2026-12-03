<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model\System\Message;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Notification\MessageInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mconnect\EmailLog\Model\Config;

/**
 * Admin system message when "Disable Email Communications" is Yes at default scope or for a store view.
 */
class EmailDisabled implements MessageInterface
{
    /** @var Config */
    private $config;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var string[]|null */
    private $scopes;

    public function __construct(
        Config $config,
        StoreManagerInterface $storeManager,
        AuthorizationInterface $authorization
    ) {
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->authorization = $authorization;
    }

    /**
     * @return string
     */
    public function getIdentity()
    {
        return 'mconnect_email_log_disabled_' . sha1(implode('|', $this->getDisabledScopes()));
    }

    /**
     * @return bool
     */
    public function isDisplayed()
    {
        return $this->config->isNoticeEnabled()
            && $this->authorization->isAllowed('Mconnect_EmailLog::log')
            && $this->getDisabledScopes() !== [];
    }

    /**
     * @return \Magento\Framework\Phrase|string
     */
    public function getText()
    {
        return __(
            'Magento is not sending any email for: %1. Customers get no order, invoice, shipment or password emails there. '
            . 'Change it in Stores > Configuration > Advanced > System > Mail Sending Settings > Disable Email Communications.',
            implode(', ', $this->getDisabledScopes())
        );
    }

    /**
     * @return int
     */
    public function getSeverity()
    {
        return self::SEVERITY_MAJOR;
    }

    /**
     * @return string[]
     */
    private function getDisabledScopes(): array
    {
        if ($this->scopes !== null) {
            return $this->scopes;
        }
        $scopes = [];
        try {
            if ($this->config->isSendingDisabledByDefault()) {
                $scopes[] = (string)__('Default Config');
            }
            foreach ($this->storeManager->getStores(false) as $store) {
                if ($this->config->isSendingDisabled((int)$store->getId())) {
                    $scopes[] = (string)__('store view "%1"', $store->getName());
                }
            }
        } catch (\Throwable $e) {
            $scopes = [];
        }
        $this->scopes = $scopes;
        return $scopes;
    }
}
