<?php

namespace Rajucs\ConsentLedger\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One consent decision. Rows are only ever added.
 *
 * The guard below covers Eloquent model calls only. Query builder and raw SQL
 * bypass it, which is why each row is also hash-chained.
 *
 * @property int $id
 * @property string $visitor_id
 * @property string $action
 * @property array<string, bool> $categories
 * @property int $policy_version
 * @property string|null $ip_hash
 * @property string $previous_hash
 * @property string $hash
 * @property Carbon $created_at
 */
class ConsentRecord extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'consent_records';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Consent records cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Consent records cannot be deleted.'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'policy_version' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
