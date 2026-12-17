<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Models\ChatLog;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChatLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-chatbot');
        $search = trim((string) $request->query('q'));
        $source = (string) $request->query('source');

        return view('comelec.chat-logs.index', [
            'logs' => ChatLog::with('user')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('message', 'like', "%{$search}%")->orWhere('response', 'like', "%{$search}%")))
                ->when(in_array($source, ['claude', 'faq', 'fallback', 'refused'], true), fn ($q) => $q->where('source', $source))
                ->latest('created_at')->latest('id')
                ->paginate(25)->withQueryString(),
            'search' => $search,
            'source' => $source,
            'retention' => config('chatbot.retention_days'),
        ]);
    }

    public function show(ChatLog $chatLog): View
    {
        Gate::authorize('manage-chatbot');

        return view('comelec.chat-logs.show', [
            'log' => $chatLog->load('user'),
            'thread' => ChatLog::where('session_hash', $chatLog->session_hash)->orderBy('created_at')->orderBy('id')->get(),
        ]);
    }

    /** Apply the retention period now instead of waiting for the daily job. */
    public function purge(AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-chatbot');

        $deleted = ChatLog::where('created_at', '<', now()->subDays(config('chatbot.retention_days')))->delete();
        $audit->log('chat_logs.purged', null, "{$deleted} deleted");

        return back()->with('status', "{$deleted} chat log(s) older than ".config('chatbot.retention_days').' days deleted.');
    }
}
