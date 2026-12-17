<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkRemovalRequest;
use App\Http\Requests\Admin\ElectionRequest;
use App\Models\Election;
use App\Services\AuditLogger;
use App\Services\Blockchain\Blockchain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.elections.index', [
            'elections' => Election::real()->withCount(['positions', 'electionVoters'])->latest('start_at')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.elections.create', ['election' => new Election([
            'start_at' => now()->addDay()->setTime(8, 0),
            'end_at' => now()->addDays(3)->setTime(17, 0),
            'background_theme' => 'blue-gradient',
        ])]);
    }

    public function store(ElectionRequest $request): RedirectResponse
    {
        $election = Election::create($request->validated() + ['created_by' => $request->user()->id]);
        $this->audit->log('election.created', $election, $election->title);

        return redirect()->route('admin.elections.show', $election)->with('status', 'Election created. Add positions and candidates next.');
    }

    public function show(Election $election, Blockchain $chain): View
    {
        abort_if($election->is_demo, 404);

        $election->load('positions.candidates');

        return view('admin.elections.show', [
            'election' => $election,
            'eligible' => $election->electionVoters()->where('is_verified', true)->count(),
            'voted' => $election->electionVoters()->where('has_voted', true)->count(),
            'pending' => $chain->pendingCount($election),
            'blocks' => $election->blocks()->count(),
        ]);
    }

    public function edit(Election $election): View
    {
        Gate::authorize('update', $election);

        return view('admin.elections.edit', ['election' => $election]);
    }

    public function update(ElectionRequest $request, Election $election): RedirectResponse
    {
        Gate::authorize('update', $election);

        $data = $request->validated();
        // Once active, the start time is fixed (it may already be in the past).
        if ($election->isActive()) {
            unset($data['start_at']);
        }

        $election->update($data);
        $this->audit->log('election.updated', $election, $election->title, ['changed' => array_keys($election->getChanges())]);

        return redirect()->route('admin.elections.show', $election)->with('status', 'Election updated.');
    }

    public function destroy(Election $election): RedirectResponse
    {
        DB::transaction(function () use ($election) {
            $draft = Election::real()->lockForUpdate()->findOrFail($election->id);
            $this->deleteDraft($draft);
        }, 3);

        return redirect()->route('admin.elections.index')->with('status', 'Draft election deleted.');
    }

    public function destroySelected(BulkRemovalRequest $request): RedirectResponse
    {
        $count = DB::transaction(function () use ($request) {
            $drafts = $request->lockedSelection(Election::real()->where('status', ElectionStatus::Draft));
            foreach ($drafts as $draft) {
                $this->deleteDraft($draft);
            }

            return $drafts->count();
        }, 3);

        return redirect()->route('admin.elections.index')->with('status', "Draft elections deleted: {$count}.");
    }

    private function deleteDraft(Election $election): void
    {
        Gate::authorize('delete', $election);
        $this->audit->log('election.deleted', $election, $election->title);
        $election->delete();
    }
}
