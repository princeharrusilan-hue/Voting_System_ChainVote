<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Services\AuditLogger;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ElectionStatusController extends Controller
{
    public function __construct(
        private readonly ElectionLifecycle $lifecycle,
        private readonly AuditLogger $audit,
    ) {}

    public function update(Request $request, Election $election): RedirectResponse
    {
        abort_if($election->is_demo, 404);

        $data = $request->validate(['status' => ['required', Rule::in(['active', 'closed'])]]);
        $from = $election->status->value;

        if ($data['status'] === 'active') {
            $this->lifecycle->activate($election);
            $message = 'Election activated. The genesis block has been created.';
        } else {
            $this->lifecycle->close($election, $request->user()->id);
            $message = 'Election closed. Remaining ballots were sealed and the final chain head was anchored.';
        }

        $this->audit->log('election.status_changed', $election, "{$from} -> {$data['status']}", ['from' => $from, 'to' => $data['status']]);

        return redirect()->route('admin.elections.show', $election)->with('status', $message);
    }

    public function liveResults(Request $request, Election $election): RedirectResponse
    {
        $request->validate(['published' => [$request->routeIs('comelec.*') ? 'required' : 'sometimes', 'boolean']]);

        $published = DB::transaction(function () use ($request, $election) {
            $current = Election::whereKey($election->getKey())->lockForUpdate()->firstOrFail();
            abort_if($current->is_demo || ! $current->isActive() || $current->isPastEnd(), 404);
            $desired = $request->has('published') ? $request->boolean('published') : ! $current->live_results;
            if ($desired !== $current->live_results) {
                $current->update(['live_results' => $desired]);
                $this->audit->log('election.live_results', $current, $desired ? 'enabled' : 'disabled');
            }

            return $desired;
        }, 3);

        return back()->with('status', $published ? 'Voters can now see live results.' : 'Live results are hidden.');
    }
}
