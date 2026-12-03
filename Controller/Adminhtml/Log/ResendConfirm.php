<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Controller\Adminhtml\Log;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Mconnect\EmailLog\Model\Resender;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;

/**
 * Step one of resend: a page that shows what will be sent, with a POST form.
 */
class ResendConfirm extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_EmailLog::resend';

    /** @var LogResource */
    private $resource;

    /** @var Resender */
    private $resender;

    public function __construct(Context $context, LogResource $resource, Resender $resender)
    {
        parent::__construct($context);
        $this->resource = $resource;
        $this->resender = $resender;
    }

    public function execute(): ResultInterface
    {
        $id = (int)$this->getRequest()->getParam('id');
        $row = $id > 0 ? $this->resource->loadRow($id) : null;
        if ($row === null || !$this->resender->canResend($row)) {
            $this->messageManager->addErrorMessage(
                __('This email cannot be resent. Resend must be enabled and the message body must be stored.')
            );
            /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
            $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            return $id > 0 ? $redirect->setPath('*/*/view', ['id' => $id]) : $redirect->setPath('*/*/index');
        }
        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('Mconnect_EmailLog::log');
        $resultPage->getConfig()->getTitle()->prepend(__('Resend Email #%1', $id));
        return $resultPage;
    }
}
