<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Dates in mconnect_email_log are UTC ("Y-m-d H:i:s"), written explicitly.
 */
class Log extends AbstractDb
{
    public const TABLE = 'mconnect_email_log';

    public const STATUS_SENT = 1;
    public const STATUS_FAILED = 2;
    public const STATUS_DISABLED = 3;

    protected function _construct()
    {
        $this->_init(self::TABLE, 'log_id');
    }

    /**
     * @param array<string, mixed> $row
     */
    public function addRow(array $row): int
    {
        $connection = $this->getConnection();
        $connection->insert($this->getMainTable(), $row);
        return (int)$connection->lastInsertId($this->getMainTable());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function loadRow(int $logId): ?array
    {
        $connection = $this->getConnection();
        $row = $connection->fetchRow(
            $connection->select()->from($this->getMainTable())->where('log_id = ?', $logId)
        );
        return $row ?: null;
    }

    public function findLatestResend(int $originalId): int
    {
        $connection = $this->getConnection();
        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['log_id'])
                ->where('resent_from = ?', $originalId)
                ->order('log_id DESC')
                ->limit(1)
        );
    }

    /**
     * Deletes rows older than the cutoff in batches. Stops at $maxBatches or at the deadline.
     */
    public function deleteOlderThan(string $beforeUtc, int $batchSize, int $maxBatches, float $deadline): int
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $deleted = 0;
        for ($i = 0; $i < $maxBatches && microtime(true) < $deadline; $i++) {
            $ids = $connection->fetchCol(
                $connection->select()
                    ->from($table, ['log_id'])
                    ->where('created_at < ?', $beforeUtc)
                    ->order('created_at ASC')
                    ->limit($batchSize)
            );
            if (!$ids) {
                break;
            }
            $deleted += (int)$connection->delete($table, ['log_id IN (?)' => $ids]);
            if (count($ids) < $batchSize) {
                break;
            }
        }
        return $deleted;
    }

    /**
     * Clears stored bodies older than the cutoff in batches.
     */
    public function clearBodiesOlderThan(string $beforeUtc, int $batchSize, int $maxBatches, float $deadline): int
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $cleared = 0;
        for ($i = 0; $i < $maxBatches && microtime(true) < $deadline; $i++) {
            $ids = $connection->fetchCol(
                $connection->select()
                    ->from($table, ['log_id'])
                    ->where('created_at < ?', $beforeUtc)
                    ->where('body IS NOT NULL')
                    ->order('created_at ASC')
                    ->limit($batchSize)
            );
            if (!$ids) {
                break;
            }
            $cleared += (int)$connection->update(
                $table,
                ['body' => null, 'body_type' => ''],
                ['log_id IN (?)' => $ids]
            );
            if (count($ids) < $batchSize) {
                break;
            }
        }
        return $cleared;
    }
}
