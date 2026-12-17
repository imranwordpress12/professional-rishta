<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\QueryConversation;
use App\Models\QueryMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QueryConversationController extends Controller
{
    public function show(Request $request): View
    {
        $conversation = QueryConversation::query()->firstOrCreate([
            'user_id' => $request->user()->id,
        ]);
        Gate::authorize('view', $conversation);

        return view('member.queries', [
            'conversation' => $conversation->load(['messages.sender']),
        ]);
    }

    public function reply(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        $conversation = QueryConversation::query()->firstOrCreate([
            'user_id' => $request->user()->id,
        ]);
        Gate::authorize('reply', $conversation);

        QueryMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $request->user()->id,
            'is_admin' => false,
            'body' => trim((string) $data['body']),
        ]);

        return back()->with('status', 'Your message was sent to Admin.');
    }
}
