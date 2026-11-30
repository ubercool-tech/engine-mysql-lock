<?php

namespace Engine\Lock\MySQL;

use Engine\Database\Exception\CoreDatabaseException;
use Engine\Database\MySQL\MySQLClient;
use Engine\Lock\Contract\LockRepositoryInterface;

class MySQLLockRepository implements LockRepositoryInterface
{
    public function __construct(
        private string $storageTableName,
        private MySQLClient $storage,
    )
    {
    }

    /**
     * @throws CoreDatabaseException
     */
    public function acquire(string $key, int $ttl = 10): bool
    {
        $this
            ->storage
            ->delete(
                $this->storageTableName,
                [
                    'expires_at' => [
                        'operator' => '<=',
                        'value' => $this->formatTimestamp(time()),
                    ],
                ],
            );

        $insertId = $this
            ->storage
            ->insert(
                $this->storageTableName,
                [
                    'key' => $key,
                    'expires_at' => $this->formatTimestamp(time() + $ttl),
                ],
                [
                    'ignore' => true,
                ],
            );

        return (string) $insertId !== '0';
    }

    /**
     * @throws CoreDatabaseException
     */
    public function release(string $key): void
    {
        $this
            ->storage
            ->delete(
                $this->storageTableName,
                [
                    '`key`' => $key,
                ],
            );
    }

    private function formatTimestamp(int $timestamp): string
    {
        return date('Y-m-d H:i:s', $timestamp);
    }
}
