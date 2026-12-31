<?php

namespace App\Console\Commands;

use App\Actions\Notifications\NotifyUpcomingDeletions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('organizations:notify-upcoming-deletions')]
#[Description('Warn the super admin about the centers whose data will be deleted within the warning days (safe to run more than once)')]
class NotifyUpcomingDeletionsCommand extends Command
{
    public function handle(NotifyUpcomingDeletions $notifyUpcomingDeletions): int
    {
        $this->info('Notifications created: '.$notifyUpcomingDeletions->handle());

        return self::SUCCESS;
    }
}
