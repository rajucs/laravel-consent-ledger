<?php

namespace Rajucs\ConsentLedger\Ledger;

final readonly class VerificationResult
{
    public function __construct(
        public int $rows,
        public string $head,
        public ?int $brokenId = null,
        public ?string $reason = null,
    ) {}

    public function passed(): bool
    {
        return $this->reason === null;
    }
}
