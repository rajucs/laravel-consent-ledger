<?php

namespace Rajucs\ConsentLedger\Tests\Unit;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Rajucs\ConsentLedger\Ledger\HashChain;
use Rajucs\ConsentLedger\Models\ConsentRecord;
use Rajucs\ConsentLedger\Tests\TestCase;

class HashChainTest extends TestCase
{
    public function test_each_row_points_to_the_row_before_it(): void
    {
        [$first, $second] = [$this->append(), $this->append()];

        $this->assertSame(HashChain::GENESIS, $first->previous_hash);
        $this->assertSame($first->hash, $second->previous_hash);

        $result = (new HashChain)->verify();

        $this->assertTrue($result->passed());
        $this->assertSame(2, $result->rows);
        $this->assertSame($second->hash, $result->head);
    }

    public function test_an_empty_ledger_passes(): void
    {
        $this->artisan('consent:verify')
            ->expectsOutputToContain('Rows checked: 0')
            ->assertSuccessful();
    }

    #[DataProvider('edits')]
    public function test_verify_finds_an_edited_row(string $column, mixed $value): void
    {
        $this->append();
        $target = $this->append();
        $this->append();

        DB::table('consent_records')->where('id', $target->id)->update([$column => $value]);

        $this->artisan('consent:verify')
            ->expectsOutputToContain("Broken at row {$target->id}")
            ->assertFailed();
    }

    /** @return array<string, array{string, mixed}> */
    public static function edits(): array
    {
        return [
            'visitor' => ['visitor_id', 'ffffffff-ffff-4fff-8fff-ffffffffffff'],
            'action' => ['action', 'withdrawn'],
            'categories' => ['categories', '{"necessary":true,"analytics":true}'],
            'categories not a map' => ['categories', '"oops"'],
            'policy version' => ['policy_version', 9],
            'ip hash' => ['ip_hash', str_repeat('e', 64)],
            'time' => ['created_at', '2000-01-01 00:00:00'],
            'previous hash' => ['previous_hash', str_repeat('e', 64)],
            'own hash' => ['hash', str_repeat('e', 64)],
        ];
    }

    public function test_verify_finds_a_row_removed_from_the_middle(): void
    {
        $this->append();
        $removed = $this->append();
        $next = $this->append();

        DB::table('consent_records')->where('id', $removed->id)->delete();

        $this->assertSame($next->id, (new HashChain)->verify()->brokenId);
    }

    public function test_verify_finds_that_the_newest_row_was_removed(): void
    {
        $this->append();
        $newest = $this->append();

        DB::table('consent_records')->where('id', $newest->id)->delete();

        $this->artisan('consent:verify')
            ->expectsOutputToContain('newest rows are missing')
            ->assertFailed();
    }

    /** A known limit: only an earlier copy of the last hash reveals this. */
    public function test_removing_the_newest_row_and_rewinding_the_head_is_not_detected(): void
    {
        $first = $this->append();
        $newest = $this->append();

        DB::table('consent_records')->where('id', $newest->id)->delete();
        DB::table('consent_chain_head')->update(['hash' => $first->hash]);

        $result = (new HashChain)->verify();

        $this->assertTrue($result->passed());
        $this->assertNotSame($newest->hash, $result->head);
    }

    public function test_the_database_refuses_to_fork_the_chain(): void
    {
        $this->append();

        DB::table('consent_chain_head')->update(['hash' => HashChain::GENESIS]);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->append();
    }

    private function append(): ConsentRecord
    {
        return (new HashChain)->append([
            'visitor_id' => '0b0e6c1e-6f0a-4c3e-9a57-1f2f3a4b5c6d',
            'action' => 'given',
            'categories' => ['necessary' => true, 'analytics' => false],
            'policy_version' => 1,
            'ip_hash' => null,
        ]);
    }
}
