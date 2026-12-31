<?php

namespace App\Actions\Organizations;

use App\Actions\Notifications\CreateAdminNotification;
use App\Enums\AdminNotificationType;
use App\Models\Exam;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes a center with everything it owns, permanently: the database cascades from the organization to every
 * row that carries its id (users, groups, sessions, students, guardians, enrollments, attendance, charges,
 * payments, exams, grades, questions, messages, subscriptions), the login sessions of its users are removed and
 * its exam PDFs are deleted from the private disk. The super admin gets a "center deleted" notification that
 * keeps the center's name. Everything in the database happens in one transaction.
 */
class DeleteOrganization
{
    public function __construct(private readonly CreateAdminNotification $createNotification) {}

    public function handle(Organization $organization): void
    {
        $lastPeriod = $organization->subscriptions()->with('plan:id,name')->orderByDesc('ends_at')->first();
        $userIds = User::query()->where('organization_id', $organization->id)->pluck('id');

        DB::transaction(function () use ($organization, $lastPeriod, $userIds): void {
            // Created before the delete: the database then empties its organization_id and keeps its name.
            $this->createNotification->handle($organization, AdminNotificationType::CENTER_DELETED, [
                'plan_name' => $lastPeriod?->plan->name,
                'trial_ended_on' => $lastPeriod?->ends_at->toDateString(),
                'deleted_on' => today()->toDateString(),
            ]);

            DB::table('sessions')->whereIn('user_id', $userIds)->delete();

            $organization->delete();
        });

        // The files go last: a failed delete never leaves a center without its files, only files without a center.
        Storage::disk(Exam::PAPER_DISK)->deleteDirectory('exam-papers/'.$organization->id);
    }
}
