<?php

namespace App\Http\Controllers;

use App\Actions\Messages\PrepareRecentAttendanceMessages;
use App\Actions\Messages\ResetMessageBody;
use App\Actions\Messages\UpdateMessageBody;
use App\Actions\Messages\UpdateMessageStatus;
use App\Enums\MessageStatus;
use App\Http\Requests\Messages\ListMessagesRequest;
use App\Http\Requests\Messages\UpdateMessageBodyRequest;
use App\Http\Requests\Messages\UpdateMessageStatusRequest;
use App\Http\Resources\Messages\MessageResource;
use App\Models\Message;
use App\Queries\Messages\MessagesQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(ListMessagesRequest $request, MessagesQuery $messages): Response
    {
        return Inertia::render('messages/Index', [
            'messages' => MessageResource::collection($messages([
                'status' => $request->status(),
                'type' => $request->type(),
                'search' => $request->search(),
                'from' => $request->from(),
                'to' => $request->to(),
            ]))->response()->getData(true),
            'filters' => [
                'status' => $request->status()->value ?? 'all',
                'type' => $request->type()->value ?? 'all',
                'q' => $request->search(),
                'from' => $request->from(),
                'to' => $request->to(),
            ],
        ]);
    }

    /**
     * Prepares the messages of every recent session with absent or late students.
     */
    public function prepare(PrepareRecentAttendanceMessages $prepareMessages): RedirectResponse
    {
        $prepared = $prepareMessages->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.prepared', $prepared, ['count' => $prepared])]);

        return to_route('messages.index');
    }

    /**
     * Silent on success (the page already shows the new state); a refusal or a skipped guardian shows a message.
     */
    public function update(UpdateMessageStatusRequest $request, Message $message, UpdateMessageStatus $updateStatus): RedirectResponse
    {
        $result = $updateStatus->handle($message, $request->status());

        if ($result === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.not_updated')]);
        } elseif ($result === MessageStatus::SKIPPED) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.opted_out')]);
        }

        return back();
    }

    /**
     * Rewrites the text of this one message (for one guardian) without touching the center's template.
     */
    public function updateBody(UpdateMessageBodyRequest $request, Message $message, UpdateMessageBody $updateBody): RedirectResponse
    {
        if (! $updateBody->handle($message, $request->validated('body'))) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.body_not_updated')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.body_updated')]);

        return back();
    }

    /**
     * Puts this one message back to the text the center's template gives.
     */
    public function resetBody(Message $message, ResetMessageBody $resetBody): RedirectResponse
    {
        if (! $resetBody->handle($message)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.body_not_updated')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.body_reset')]);

        return back();
    }
}
