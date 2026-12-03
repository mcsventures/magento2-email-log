<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Cron;

use Mconnect\EmailLog\Model\Config;
use Mconnect\EmailLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Daily: delete old log rows and clear old message bodies. Runs even when logging is switched off,
 * so turning the module off does not keep personal data longer than the retention settings.
 */
class Purge
{
    private const BATCH_SIZE = 1000;
    private const MAX_BATCHES = 50;
    private const TIME_BUDGET_SECONDS = 20;

    /** @var Config */
    private $config;

    /** @var LogResource */
    private $resource;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Config $config, LogResource $resource, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        $deadline = microtime(true) + self::TIME_BUDGET_SECONDS;
        try {
            // Bodies first: they hold the personal data, and a large backlog of old rows must not use up
            // the time budget before old bodies are cleared.
            $bodyBeforeUtc = gmdate('Y-m-d H:i:s', time() - $this->config->getBodyRetentionDays() * 86400);
            $cleared = $this->resource->clearBodiesOlderThan(
                $bodyBeforeUtc,
                self::BATCH_SIZE,
                self::MAX_BATCHES,
                $deadline
            );

            $beforeUtc = gmdate('Y-m-d H:i:s', time() - $this->config->getRetentionDays() * 86400);
            $deleted = $this->resource->deleteOlderThan($beforeUtc, self::BATCH_SIZE, self::MAX_BATCHES, $deadline);
            if ($deleted > 0 || $cleared > 0) {
                $this->logger->info('Email log purge', ['rows_deleted' => $deleted, 'bodies_cleared' => $cleared]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Email log purge failed: ' . $e->getMessage());
        }
    }
}
