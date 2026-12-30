<?php

namespace Rajucs\ConsentLedger\Tests\Database;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Rajucs\ConsentLedger\ConsentServiceProvider;
use Rajucs\ConsentLedger\Ledger\HashChain;
use Rajucs\ConsentLedger\Models\ConsentRecord;
use Throwable;

/**
 * Several processes write at once. This needs a database server, so it is
 * skipped on the default in-memory SQLite.
 *
 * It does not use the shared TestCase: the other processes cannot see rows
 * inside that class's rolled-back transaction.
 */
class ParallelWritesTest extends TestCase
{
    use DatabaseMigrations;

    private const WORKERS = 8;

    private const WRITES = 25;

    protected function setUp(): void
    {
        if (! in_array(getenv('DB_CONNECTION'), ['mysql', 'mariadb', 'pgsql'], true) || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Needs MySQL, MariaDB or PostgreSQL, and pcntl.');
        }

        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [ConsentServiceProvider::class];
    }

    // The second case is a host app that saves consent inside its own
    // transaction, after it has already read something. MariaDB 11.6 and newer
    // then refuses the write if someone else wrote in between, so the host has
    // to retry its transaction. Many attempts, because eight processes compete.
    #[TestWith([false])]
    #[TestWith([true])]
    public function test_no_record_is_lost(bool $insideTransaction): void
    {
        // Each process has to open its own connection.
        DB::disconnect();

        $workers = [];

        for ($i = 0; $i < self::WORKERS; $i++) {
            $pid = pcntl_fork();
            $this->assertNotSame(-1, $pid);

            if ($pid === 0) {
                $this->write($insideTransaction);
            }

            $workers[] = $pid;
        }

        foreach ($workers as $pid) {
            pcntl_waitpid($pid, $status);
        }

        DB::reconnect();

        $this->assertSame(self::WORKERS * self::WRITES, ConsentRecord::count());
        $this->assertTrue((new HashChain)->verify()->passed());
    }

    private function write(bool $insideTransaction): never
    {
        try {
            for ($i = 0; $i < self::WRITES; $i++) {
                $append = fn () => (new HashChain)->append([
                    'visitor_id' => (string) Str::uuid(),
                    'action' => 'given',
                    'categories' => ['necessary' => true],
                    'policy_version' => 1,
                    'ip_hash' => null,
                ]);

                $insideTransaction
                    ? DB::transaction(function () use ($append) {
                        ConsentRecord::count();
                        $append();
                    }, attempts: 100)
                    : $append();
            }
        } catch (Throwable $e) {
            fwrite(STDERR, $e->getMessage().PHP_EOL);
        }

        // Stop here without running PHPUnit's shutdown handlers in the copy.
        posix_kill((int) getmypid(), SIGKILL);
        exit;
    }
}
