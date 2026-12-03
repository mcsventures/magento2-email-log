<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Controller\Adminhtml\Log;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;

class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_EmailLog::log';

    /** @var LogResource */
    private $resource;

    public function __construct(Context $context, LogResource $resource)
    {
        parent::__construct($context);
        $this->resource = $resource;
    }

    public function execute(): ResultInterface
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id <= 0 || $this->resource->loadRow($id) === null) {
            $this->messageManager->addErrorMessage(__('This log entry no longer exists.'));
            /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
            $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            return $redirect->setPath('*/*/index');
        }
        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('Mconnect_EmailLog::log');
        $resultPage->getConfig()->getTitle()->prepend(__('Email Log #%1', $id));
        return $resultPage;
    }
}
