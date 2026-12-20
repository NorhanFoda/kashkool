<?php

namespace App\Console\Commands;

use App\Actions\Groups\GenerateSessions;
use App\Models\Group;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sessions:generate')]
#[Description('Prepare upcoming class sessions for every group from its weekly slots')]
class GenerateSessionsCommand extends Command
{
    public function handle(GenerateSessions $generateSessions): int
    {
        $created = 0;

        // No authenticated user here, so groups of all organizations are visited explicitly.
        Group::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->has('schedules')
            ->each(function (Group $group) use ($generateSessions, &$created): void {
                $created += $generateSessions->handle($group);
            });

        $this->info("Created {$created} sessions.");

        return self::SUCCESS;
    }
}
