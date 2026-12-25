<?php

namespace App\Console\Commands;

use App\Actions\Payments\GenerateMonthlyCharges;
use App\Models\Organization;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('charges:generate')]
#[Description('Create the monthly fees that opened for every center (safe to run more than once)')]
class GenerateChargesCommand extends Command
{
    public function handle(GenerateMonthlyCharges $generateCharges): int
    {
        $created = 0;

        foreach (Organization::query()->pluck('id') as $organizationId) {
            $created += $generateCharges->handle(organizationId: $organizationId);
        }

        $this->info("Charges created: {$created}");

        return self::SUCCESS;
    }
}
