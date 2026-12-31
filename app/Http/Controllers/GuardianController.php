<?php

namespace App\Http\Controllers;

use App\Actions\Guardians\DeleteGuardian;
use App\Actions\Guardians\SetGuardianOptOut;
use App\Http\Requests\Guardians\GuardianOptOutRequest;
use App\Http\Resources\Guardians\GuardianResource;
use App\Models\Guardian;
use App\Models\Student;
use App\Queries\Guardians\ListGuardiansQuery;
use App\Queries\Guardians\SearchGuardiansQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuardianController extends Controller
{
    public function index(Request $request, ListGuardiansQuery $listGuardians): Response
    {
        $search = trim($request->string('q')->toString());

        return Inertia::render('guardians/Index', [
            'guardians' => GuardianResource::collection($listGuardians(['search' => $search]))->response()->getData(true),
            'filters' => ['q' => $search],
        ]);
    }

    public function search(Request $request, SearchGuardiansQuery $searchGuardians): JsonResponse
    {
        return GuardianResource::collection($searchGuardians($request->string('q')->toString()))->response();
    }

    public function destroy(Guardian $guardian, DeleteGuardian $deleteGuardian): RedirectResponse
    {
        $orphans = $deleteGuardian->handle($guardian);

        if ($orphans->isNotEmpty()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('guardians.only_guardian', ['students' => $orphans->map(fn (Student $student): string => $student->name)->implode('، ')]),
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('guardians.deleted')]);

        return back();
    }

    /**
     * Stops (or resumes) the messages of one guardian, for every message type.
     */
    public function optOut(GuardianOptOutRequest $request, Guardian $guardian, SetGuardianOptOut $setOptOut): RedirectResponse
    {
        $setOptOut->handle($guardian, $request->optedOut());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __($request->optedOut() ? 'guardians.opted_out' : 'guardians.opted_in', ['name' => $guardian->name]),
        ]);

        return back();
    }
}
