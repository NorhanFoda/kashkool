<?php

namespace App\Http\Controllers;

use App\Actions\Messages\PrepareAttendanceMessages;
use App\Http\Resources\Messages\MessageResource;
use App\Http\Resources\Sessions\SessionResource;
use App\Models\ClassSession;
use App\Queries\Messages\SessionMessagesQuery;
use App\Queries\Organizations\NotificationSettingsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionMessageController extends Controller
{
    public function index(Request $request, ClassSession $classSession, SessionMessagesQuery $messages, NotificationSettingsQuery $notifications): Response
    {
        $classSession->load('group');

        return Inertia::render('sessions/Messages', [
            'session' => (new SessionResource($classSession))->resolve(),
            'messages' => MessageResource::collection($messages($classSession))->resolve(),
            'notifications' => $notifications($request->user()),
        ]);
    }

    public function prepare(ClassSession $classSession, PrepareAttendanceMessages $prepareMessages): RedirectResponse
    {
        $prepared = $prepareMessages->handle($classSession);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.prepared', $prepared, ['count' => $prepared])]);

        return to_route('sessions.messages.index', $classSession);
    }
}
