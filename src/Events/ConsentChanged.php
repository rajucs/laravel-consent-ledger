<?php

namespace Rajucs\ConsentLedger\Events;

use Rajucs\ConsentLedger\Models\ConsentRecord;

/** A visitor replaced an earlier choice. */
final readonly class ConsentChanged
{
    public function __construct(public ConsentRecord $record) {}
}
