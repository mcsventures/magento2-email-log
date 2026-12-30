<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\EmailLog\Model\Config;
use Mconnect\EmailLog\Model\ResourceModel\Log\Collection;
use Mconnect\EmailLog\Model\ResourceModel\Log\CollectionFactory;

class LogList implements ArgumentInterface
{
    public const PAGE_SIZE = 50;

    /** @var CollectionFactory */
    private $collectionFactory;

    /** @var RequestInterface */
    private $request;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var Config */
    private $config;

    /** @var Collection|null */
    private $collection;

    public function __construct(
        CollectionFactory $collectionFactory,
        RequestInterface $request,
        UrlInterface $urlBuilder,
        Config $config
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->request = $request;
        $this->urlBuilder = $urlBuilder;
        $this->config = $config;
    }

    public function isLoggingEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function isSendingDisabledByDefault(): bool
    {
        return $this->config->isSendingDisabledByDefault();
    }

    /**
     * @return array{status: string, to: string, order: string, template: string}
     */
    public function getFilters(): array
    {
        $status = (string)$this->request->getParam('status', '');
        if (!in_array($status, ['1', '2', '3'], true)) {
            $status = '';
        }
        return [
            'status' => $status,
            'to' => $this->clean((string)$this->request->getParam('to', ''), 255),
            'order' => $this->clean((string)$this->request->getParam('order', ''), 50),
            'template' => $this->clean((string)$this->request->getParam('template', ''), 255),
        ];
    }

    public function getCurrentPage(): int
    {
        $page = (int)$this->request->getParam('p', 1);
        $last = $this->getLastPage();
        if ($page < 1) {
            return 1;
        }
        return $page > $last ? $last : $page;
    }

    public function getTotal(): int
    {
        return (int)$this->getBaseCollection()->getSize();
    }

    public function getLastPage(): int
    {
        return max(1, (int)ceil($this->getTotal() / self::PAGE_SIZE));
    }

    public function getRows(): Collection
    {
        $collection = $this->getBaseCollection();
        $collection->setPageSize(self::PAGE_SIZE);
        $collection->setCurPage($this->getCurrentPage());
        return $collection;
    }

    public function getPageUrl(int $page): string
    {
        $params = array_filter($this->getFilters(), static function ($value) {
            return $value !== '';
        });
        $params['p'] = $page;
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/index', ['_query' => $params]);
    }

    public function getFilterActionUrl(): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/index');
    }

    public function getViewUrl(int $logId): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/view', ['id' => $logId]);
    }

    public function getOrderUrl(int $orderId): string
    {
        return $this->urlBuilder->getUrl('sales/order/view', ['order_id' => $orderId]);
    }

    private function clean(string $value, int $length): string
    {
        $value = trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $length, 'UTF-8');
        }
        return substr($value, 0, $length);
    }

    private function getBaseCollection(): Collection
    {
        if ($this->collection === null) {
            $collection = $this->collectionFactory->create();
            $collection->addFieldToSelect([
                'log_id', 'created_at', 'status', 'to_email', 'recipients', 'subject',
                'template_id', 'store_id', 'order_id', 'order_increment_id', 'resent_from',
            ]);
            $filters = $this->getFilters();
            if ($filters['status'] !== '') {
                $collection->addFieldToFilter('status', (int)$filters['status']);
            }
            if ($filters['to'] !== '') {
                $collection->addFieldToFilter('to_email', ['like' => addcslashes($filters['to'], '\\%_') . '%']);
            }
            if ($filters['order'] !== '') {
                $collection->addFieldToFilter('order_increment_id', $filters['order']);
            }
            if ($filters['template'] !== '') {
                $collection->addFieldToFilter('template_id', $filters['template']);
            }
            $collection->setOrder('log_id', Collection::SORT_ORDER_DESC);
            $this->collection = $collection;
        }
        return $this->collection;
    }
}
