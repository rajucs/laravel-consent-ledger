<?php

namespace Rajucs\ConsentLedger\Events;

use Rajucs\ConsentLedger\Models\ConsentRecord;

/** A visitor made a choice and had none in force before. This includes rejecting everything. */
final readonly class ConsentGiven
{
    public function __construct(public ConsentRecord $record) {}
}
