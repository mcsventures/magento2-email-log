<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Controller\Adminhtml\Log;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Mconnect\EmailLog\Model\Resender;

/**
 * Step two of resend: POST only. The admin form key is checked by Magento before execute().
 */
class Resend extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_EmailLog::resend';

    /** @var Resender */
    private $resender;

    public function __construct(Context $context, Resender $resender)
    {
        parent::__construct($context);
        $this->resender = $resender;
    }

    public function execute(): ResultInterface
    {
        $id = (int)$this->getRequest()->getParam('id');
        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if ($id <= 0 || $this->getRequest()->getParam('confirm') !== '1') {
            $this->messageManager->addErrorMessage(__('Please confirm the resend.'));
            return $redirect->setPath('*/*/index');
        }
        try {
            $newId = $this->resender->resend($id);
            $this->messageManager->addSuccessMessage(__('The email was handed to the mail server again.'));
            return $redirect->setPath('*/*/view', ['id' => $newId > 0 ? $newId : $id]);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('The email could not be resent. See var/log/email_log.log.'));
        }
        return $redirect->setPath('*/*/view', ['id' => $id]);
    }
}
