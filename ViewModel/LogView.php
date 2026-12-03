<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\EmailLog\Model\Config;
use Mconnect\EmailLog\Model\Resender;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;

class LogView implements ArgumentInterface
{
    /** @var RequestInterface */
    private $request;

    /** @var LogResource */
    private $resource;

    /** @var Resender */
    private $resender;

    /** @var Config */
    private $config;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var array<string, mixed>|null|false */
    private $row = false;

    public function __construct(
        RequestInterface $request,
        LogResource $resource,
        Resender $resender,
        Config $config,
        AuthorizationInterface $authorization,
        UrlInterface $urlBuilder
    ) {
        $this->request = $request;
        $this->resource = $resource;
        $this->resender = $resender;
        $this->config = $config;
        $this->authorization = $authorization;
        $this->urlBuilder = $urlBuilder;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRow(): ?array
    {
        if ($this->row === false) {
            $id = (int)$this->request->getParam('id');
            $this->row = $id > 0 ? $this->resource->loadRow($id) : null;
        }
        return $this->row;
    }

    /**
     * HTML body for the sandboxed preview frame. Web font rules are removed: the frame has no origin
     * (no allow-same-origin), so the browser blocks font downloads and logs console errors for each one.
     * The stored body and the body used for Resend are not changed.
     */
    public function getPreviewHtml(): string
    {
        $row = $this->getRow();
        $html = $row !== null ? (string)$row['body'] : '';
        $clean = preg_replace(
            ['/@import\s+(?:url\(\s*)?["\x27]?[^"\x27\s<>;)]+["\x27]?\s*\)?[^;<>{}]*;/i', '/@font-face\s*\{[^}]*\}/i'],
            '',
            $html
        );
        return is_string($clean) ? $clean : $html;
    }

    public function canResend(): bool
    {
        $row = $this->getRow();
        return $row !== null
            && $this->authorization->isAllowed('Mconnect_EmailLog::resend')
            && $this->resender->canResend($row);
    }

    /**
     * Why there is no Resend button, for the admin user.
     */
    public function getResendHint(): string
    {
        $row = $this->getRow();
        if ($row === null || $this->canResend()) {
            return '';
        }
        if (!$this->config->isResendEnabled()) {
            return (string)__('Resend is off. Turn it on in Stores > Configuration > M-Connect Media > Email Log > Resend.');
        }
        if (empty($row['body'])) {
            return (string)__('The message body was not stored, so it cannot be resent.');
        }
        if (!$this->authorization->isAllowed('Mconnect_EmailLog::resend')) {
            return (string)__('Your admin role does not include "Resend Logged Emails".');
        }
        return (string)__('No valid To address is stored for this message.');
    }

    /**
     * @return string[]
     */
    public function getResendRecipients(): array
    {
        $row = $this->getRow();
        return $row !== null ? $this->resender->getRecipients($row) : [];
    }

    public function getIndexUrl(): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/index');
    }

    public function getViewUrl(int $logId): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/view', ['id' => $logId]);
    }

    public function getResendConfirmUrl(int $logId): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/resendconfirm', ['id' => $logId]);
    }

    public function getResendPostUrl(): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/resend');
    }

    public function getOrderUrl(int $orderId): string
    {
        return $this->urlBuilder->getUrl('sales/order/view', ['order_id' => $orderId]);
    }

    public function getOrderLogUrl(string $incrementId): string
    {
        return $this->urlBuilder->getUrl('mconnect_emaillog/log/index', ['_query' => ['order' => $incrementId]]);
    }
}
