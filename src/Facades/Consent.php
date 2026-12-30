<?php

namespace Rajucs\ConsentLedger\Facades;

use Illuminate\Support\Facades\Facade;
use Rajucs\ConsentLedger\Models\ConsentRecord;

/**
 * @method static bool allows(string $category)
 * @method static array<string, bool>|null current()
 * @method static ConsentRecord record(array<array-key, mixed> $categories)
 * @method static ConsentRecord|null withdraw()
 */
class Consent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Rajucs\ConsentLedger\Consent::class;
    }
}
