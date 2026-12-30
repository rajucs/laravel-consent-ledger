<?php

namespace Rajucs\ConsentLedger\Console;

use Illuminate\Console\Command;
use Rajucs\ConsentLedger\Ledger\HashChain;

class VerifyCommand extends Command
{
    protected $signature = 'consent:verify';

    protected $description = 'Check the consent ledger and report the first broken link';

    public function handle(HashChain $chain): int
    {
        $result = $chain->verify();

        if (! $result->passed()) {
            $where = $result->brokenId === null ? 'Broken' : "Broken at row {$result->brokenId}";

            $this->error("{$where}: {$result->reason}.");
            $this->line("Rows before it that passed: {$result->rows}");

            return self::FAILURE;
        }

        $this->info("Chain intact. Rows checked: {$result->rows}");
        $this->line("Last hash: {$result->head}");

        return self::SUCCESS;
    }
}
