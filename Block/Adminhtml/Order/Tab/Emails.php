<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Block\Adminhtml\Order\Tab;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Framework\Registry;
use Magento\Sales\Api\Data\OrderInterface;
use Mconnect\EmailLog\Model\Config;
use Mconnect\EmailLog\Model\ResourceModel\Log\Collection;
use Mconnect\EmailLog\Model\ResourceModel\Log\CollectionFactory;
use Mconnect\EmailLog\ViewModel\Formatter;

/**
 * "Email Log" tab on the admin order view: the emails logged for this order.
 */
class Emails extends Template implements TabInterface
{
    public const LIMIT = 50;

    /**
     * @var string
     */
    protected $_template = 'Mconnect_EmailLog::order/emails.phtml';

    /** @var Registry */
    private $registry;

    /** @var CollectionFactory */
    private $collectionFactory;

    /** @var Config */
    private $config;

    /** @var Formatter */
    private $formatter;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param CollectionFactory $collectionFactory
     * @param Config $config
     * @param Formatter $formatter
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CollectionFactory $collectionFactory,
        Config $config,
        Formatter $formatter,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->registry = $registry;
        $this->collectionFactory = $collectionFactory;
        $this->config = $config;
        $this->formatter = $formatter;
    }

    public function getOrder(): ?OrderInterface
    {
        $order = $this->registry->registry('current_order');
        return $order instanceof OrderInterface ? $order : null;
    }

    public function getFormatter(): Formatter
    {
        return $this->formatter;
    }

    public function isLoggingEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function isSendingDisabledForOrder(): bool
    {
        $order = $this->getOrder();
        return $order !== null && $this->config->isSendingDisabled((int)$order->getStoreId());
    }

    public function getRows(): Collection
    {
        $collection = $this->collectionFactory->create();
        $order = $this->getOrder();
        $collection->addFieldToSelect([
            'log_id', 'created_at', 'status', 'to_email', 'subject', 'template_id', 'error_message', 'resent_from',
        ]);
        $collection->addFieldToFilter('order_id', $order !== null ? (int)$order->getEntityId() : 0);
        $collection->setOrder('log_id', Collection::SORT_ORDER_DESC);
        $collection->setPageSize(self::LIMIT);
        $collection->setCurPage(1);
        return $collection;
    }

    public function getViewUrl(int $logId): string
    {
        return $this->getUrl('mconnect_emaillog/log/view', ['id' => $logId]);
    }

    public function getGridUrl(): string
    {
        $order = $this->getOrder();
        return $this->getUrl(
            'mconnect_emaillog/log/index',
            ['_query' => ['order' => $order !== null ? (string)$order->getIncrementId() : '']]
        );
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('Email Log');
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    public function getTabTitle()
    {
        return __('Email Log');
    }

    /**
     * @return bool
     */
    public function canShowTab()
    {
        return $this->_authorization->isAllowed('Mconnect_EmailLog::log');
    }

    /**
     * @return bool
     */
    public function isHidden()
    {
        return false;
    }
}
