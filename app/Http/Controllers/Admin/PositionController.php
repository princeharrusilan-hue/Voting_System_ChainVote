<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PositionRequest;
use App\Models\Election;
use App\Models\Position;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(Election $election): View
    {
        Gate::authorize('modifyStructure', $election);

        return view('admin.positions.form', [
            'election' => $election,
            'position' => new Position(['allow_abstain' => true, 'seats' => 1, 'sort_order' => $election->positions()->count() + 1]),
        ]);
    }

    public function store(PositionRequest $request, Election $election): RedirectResponse
    {
        Gate::authorize('modifyStructure', $election);

        $position = $election->positions()->create($request->validated() + ['allow_abstain' => $request->boolean('allow_abstain')]);
        $this->audit->log('position.created', $position, $position->title);

        return redirect()->route('admin.elections.show', $election)->with('status', "Position \"{$position->title}\" added.");
    }

    public function edit(Position $position): View
    {
        Gate::authorize('modifyStructure', $position->election);

        return view('admin.positions.form', ['election' => $position->election, 'position' => $position]);
    }

    public function update(PositionRequest $request, Position $position): RedirectResponse
    {
        Gate::authorize('modifyStructure', $position->election);

        $position->update($request->validated() + ['allow_abstain' => $request->boolean('allow_abstain')]);
        $this->audit->log('position.updated', $position, $position->title);

        return redirect()->route('admin.elections.show', $position->election_id)->with('status', 'Position updated.');
    }

    public function destroy(Position $position): RedirectResponse
    {
        Gate::authorize('modifyStructure', $position->election);

        $this->audit->log('position.deleted', $position, $position->title);
        $position->delete();

        return back()->with('status', 'Position deleted.');
    }
}
