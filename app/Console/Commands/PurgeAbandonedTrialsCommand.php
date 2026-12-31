<?php

namespace App\Console\Commands;

use App\Actions\Organizations\PurgeAbandonedTrials;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('organizations:purge-abandoned-trials {--dry-run : List the centers without deleting anything}')]
#[Description('Permanently delete the centers that only used the trial, after the retention months (safe to run more than once)')]
class PurgeAbandonedTrialsCommand extends Command
{
    public function handle(PurgeAbandonedTrials $purgeAbandonedTrials): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $names = $purgeAbandonedTrials->handle($dryRun);

        foreach ($names as $name) {
            $this->line(($dryRun ? 'Would delete: ' : 'Deleted: ').$name);
        }

        $this->info(($dryRun ? 'Centers to delete: ' : 'Centers deleted: ').$names->count());

        return self::SUCCESS;
    }
}
