<?php

namespace App\Console\Commands;

use App\Actions\Messages\PreparePaymentReminders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('charges:remind')]
#[Description('Prepare today\'s payment reminders for every center (safe to run more than once)')]
class PrepareRemindersCommand extends Command
{
    public function handle(PreparePaymentReminders $prepareReminders): int
    {
        $prepared = $prepareReminders->handle();

        $this->info("Reminders prepared: {$prepared}");

        return self::SUCCESS;
    }
}
