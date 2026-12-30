<?php

namespace Rajucs\ConsentLedger\Events;

use Rajucs\ConsentLedger\Models\ConsentRecord;

/** A visitor withdrew their consent. */
final readonly class ConsentWithdrawn
{
    public function __construct(public ConsentRecord $record) {}
}
