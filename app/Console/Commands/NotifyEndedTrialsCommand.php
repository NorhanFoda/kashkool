<?php

namespace App\Console\Commands;

use App\Actions\Notifications\NotifyEndedTrials;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:notify-ended-trials')]
#[Description('Tell the super admin about trials that ended without a subscription (safe to run more than once)')]
class NotifyEndedTrialsCommand extends Command
{
    public function handle(NotifyEndedTrials $notifyEndedTrials): int
    {
        $created = $notifyEndedTrials->handle();

        $this->info("Notifications created: {$created}");

        return self::SUCCESS;
    }
}
