<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateDeletionWarningDays;
use App\Actions\Organizations\ExemptFromDeletion;
use App\Actions\Organizations\RemoveDeletionExemption;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeletionWarningDaysRequest;
use App\Http\Requests\Admin\ExemptFromDeletionRequest;
use App\Http\Resources\Admin\PendingDeletionResource;
use App\Models\Organization;
use App\Queries\Admin\DeletionWarningDaysQuery;
use App\Queries\Organizations\PendingDeletionsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The centers about to be deleted, the exemption of one center and the number of warning days.
 */
class AdminDeletionController extends Controller
{
    public function index(PendingDeletionsQuery $pendingDeletions, DeletionWarningDaysQuery $warningDays): Response
    {
        $days = $warningDays();

        return Inertia::render('admin/deletions/Index', [
            'centers' => PendingDeletionResource::collection($pendingDeletions($days))->resolve(),
            'warningDays' => $days,
            'maxWarningDays' => DeletionWarningDaysRequest::MAX_DAYS,
            'maxExemptDays' => ExemptFromDeletionRequest::MAX_DAYS,
        ]);
    }

    public function exempt(ExemptFromDeletionRequest $request, Organization $organization, ExemptFromDeletion $exempt): RedirectResponse
    {
        $until = $exempt->handle($organization, $request->days());

        Inertia::flash('toast', $until === null
            ? ['type' => 'error', 'message' => __('deletions.not_applicable')]
            : ['type' => 'success', 'message' => __('deletions.exempted', ['until' => $until->toDateString()])]);

        return back();
    }

    public function unexempt(Organization $organization, RemoveDeletionExemption $removeExemption): RedirectResponse
    {
        $removed = $removeExemption->handle($organization);

        Inertia::flash('toast', [
            'type' => $removed ? 'success' : 'error',
            'message' => __($removed ? 'deletions.exemption_removed' : 'deletions.not_exempt'),
        ]);

        return back();
    }

    public function warningDays(DeletionWarningDaysRequest $request, UpdateDeletionWarningDays $updateWarningDays): RedirectResponse
    {
        $updateWarningDays->handle($request->days());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('deletions.warning_days_saved')]);

        return back();
    }
}
