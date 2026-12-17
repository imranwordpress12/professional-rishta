<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QueryConversation;
use App\Models\QueryMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminQueryController extends Controller
{
    public function index(): View
    {
        return view('admin.queries.index', [
            'conversations' => QueryConversation::query()
                ->with(['user', 'messages'])
                ->latest('updated_at')
                ->paginate(20),
        ]);
    }

    public function show(QueryConversation $conversation): View
    {
        return view('admin.queries.show', [
            'conversation' => $conversation->load(['user', 'messages.sender']),
        ]);
    }

    public function reply(Request $request, QueryConversation $conversation): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        QueryMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $request->user()->id,
            'is_admin' => true,
            'body' => trim((string) $data['body']),
        ]);

        $conversation->touch();

        return back()->with('status', 'Reply added to the same conversation.');
    }
}
