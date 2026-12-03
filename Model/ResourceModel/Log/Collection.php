<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model\ResourceModel\Log;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Mconnect\EmailLog\Model\Log;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'log_id';

    protected function _construct()
    {
        $this->_init(Log::class, LogResource::class);
    }
}
