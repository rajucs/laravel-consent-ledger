<?php

namespace Rajucs\ConsentLedger\Ledger;

use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\MySqlConnection;
use Rajucs\ConsentLedger\Models\ConsentRecord;

/**
 * Each row stores the hash of the row before it, and a hash of itself that
 * covers that value. Editing a row, or removing one from the middle, therefore
 * shows up when the chain is walked.
 */
class HashChain
{
    /** What the first row uses as the hash of the row before it. */
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    private const HEAD_TABLE = 'consent_chain_head';

    /**
     * @param  array{visitor_id: string, action: string, categories: array<string, bool>, policy_version: int, ip_hash: string|null}  $data
     */
    public function append(array $data): ConsentRecord
    {
        $connection = (new ConsentRecord)->getConnection();

        return $connection->transaction(
            fn (): ConsentRecord => $this->readingLatest($connection, function () use ($connection, $data): ConsentRecord {
                $head = $connection->table(self::HEAD_TABLE)->where('id', 1);

                // Write before reading: this locks the row until we commit, on
                // every database, so only one request extends the chain at a time.
                (clone $head)->update(['hash' => $connection->raw('hash')]);

                $record = new ConsentRecord($data);
                // A locking read, because a plain one can return an old value on
                // MySQL when the caller already has a transaction open.
                $record->previous_hash = (string) (clone $head)->lockForUpdate()->value('hash');
                $record->created_at = now()->startOfSecond();
                $record->hash = $this->hashOf($record);
                $record->save();

                $head->update(['hash' => $record->hash]);

                return $record;
            }),
            attempts: 5,
        );
    }

    /**
     * MariaDB can refuse to write a row that changed after the caller's
     * transaction began (error 1020). Appending needs the newest head row, so
     * switch that check off while we append, then put it back.
     *
     * @template T
     *
     * @param  Closure(): T  $append
     * @return T
     */
    private function readingLatest(ConnectionInterface $connection, Closure $append): mixed
    {
        $strict = $connection instanceof MySqlConnection && $connection->isMaria()
            && ($connection->selectOne("show variables like 'innodb_snapshot_isolation'")->Value ?? null) === 'ON';

        if (! $strict) {
            return $append();
        }

        $connection->statement('set session innodb_snapshot_isolation = off');

        try {
            return $append();
        } finally {
            $connection->statement('set session innodb_snapshot_isolation = on');
        }
    }

    /** Walk the chain from the first row and stop at the first broken link. */
    public function verify(): VerificationResult
    {
        // Read before walking, so rows added during the walk are not a problem.
        $head = (string) (new ConsentRecord)->getConnection()
            ->table(self::HEAD_TABLE)->where('id', 1)->value('hash');

        $headFound = $head === self::GENESIS;
        $previous = self::GENESIS;
        $rows = 0;

        foreach (ConsentRecord::query()->lazyById() as $record) {
            if ($record->previous_hash !== $previous) {
                return new VerificationResult($rows, $previous, $record->id,
                    'it does not follow the row before it (a row was removed, added or reordered)');
            }

            if (! hash_equals($this->hashOf($record), $record->hash)) {
                return new VerificationResult($rows, $previous, $record->id,
                    'its contents were changed after it was written');
            }

            $previous = $record->hash;
            $headFound = $headFound || $previous === $head;
            $rows++;
        }

        if (! $headFound) {
            return new VerificationResult($rows, $previous,
                reason: 'the newest rows are missing, or the chain head was changed');
        }

        return new VerificationResult($rows, $previous);
    }

    private function hashOf(ConsentRecord $record): string
    {
        // Untyped on purpose: an edited row may hold something other than an array.
        $categories = $record->getAttribute('categories');

        // Some databases reorder JSON keys, so sort before hashing.
        if (is_array($categories)) {
            ksort($categories);
        }

        return hash('sha256', json_encode([
            $record->visitor_id,
            $record->action,
            $categories,
            $record->policy_version,
            $record->ip_hash,
            $record->previous_hash,
            $record->created_at->format('Y-m-d H:i:s'),
        ], JSON_THROW_ON_ERROR));
    }
}
