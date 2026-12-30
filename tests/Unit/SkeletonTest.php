<?php

namespace Rajucs\ConsentLedger\Tests\Unit;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Rajucs\ConsentLedger\Models\ConsentRecord;
use Rajucs\ConsentLedger\Tests\TestCase;

class SkeletonTest extends TestCase
{
    public function test_config_is_loaded(): void
    {
        $this->assertArrayHasKey('necessary', config('consent.categories'));
        $this->assertFalse(config('consent.store_ip_hash'));
    }

    public function test_migration_creates_the_table(): void
    {
        $this->assertTrue(Schema::hasColumns('consent_records', [
            'id', 'visitor_id', 'action', 'categories', 'policy_version',
            'ip_hash', 'previous_hash', 'hash', 'created_at',
        ]));
    }

    public function test_categories_are_read_back_as_an_array(): void
    {
        $record = $this->record()->fresh();

        $this->assertEquals(['necessary' => true, 'analytics' => false], $record?->categories);
    }

    public function test_a_record_cannot_be_changed(): void
    {
        $record = $this->record();

        $this->expectException(LogicException::class);

        $record->update(['action' => 'withdrawn']);
    }

    public function test_a_record_cannot_be_deleted(): void
    {
        $record = $this->record();

        $this->expectException(LogicException::class);

        $record->delete();
    }

    public function test_two_records_cannot_follow_the_same_record(): void
    {
        $this->record(['hash' => str_repeat('a', 64)]);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->record(['hash' => str_repeat('b', 64)]);
    }

    /** @param array<string, mixed> $attributes */
    private function record(array $attributes = []): ConsentRecord
    {
        return ConsentRecord::create($attributes + [
            'visitor_id' => '0b0e6c1e-6f0a-4c3e-9a57-1f2f3a4b5c6d',
            'action' => 'given',
            'categories' => ['necessary' => true, 'analytics' => false],
            'policy_version' => 1,
            'previous_hash' => str_repeat('0', 64),
            'hash' => str_repeat('1', 64),
        ]);
    }
}
