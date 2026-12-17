<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Who may vote in an election, and whether they are verified.
 * Shows has_voted (like a signature list) but never anything about ballots.
 */
class ElectionVoterController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request, Election $election): View
    {
        abort_if($election->is_demo, 404);
        $search = trim((string) $request->query('q'));

        $rows = $election->electionVoters()
            ->with('user')
            ->join('users', 'users.id', '=', 'election_voters.user_id')
            // Grouped so the OR cannot escape the election_id condition.
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('users.name', 'like', "%{$search}%")
                ->orWhere('users.student_id', 'like', "%{$search}%")))
            ->orderBy('users.name')
            ->select('election_voters.*')
            ->paginate(25)
            ->withQueryString();

        return view('admin.election-voters.index', [
            'election' => $election,
            'rows' => $rows,
            'search' => $search,
            'courses' => User::voters()->whereNotNull('course')->distinct()->orderBy('course')->pluck('course'),
            'stats' => [
                'total' => $election->electionVoters()->count(),
                'verified' => $election->electionVoters()->where('is_verified', true)->count(),
                'voted' => $election->electionVoters()->where('has_voted', true)->count(),
            ],
        ]);
    }

    /** Add all active voters, or only one course, to the election. */
    public function store(Request $request, Election $election): RedirectResponse
    {
        abort_if($election->is_demo || $election->isClosed(), 404);
        $data = $request->validate([
            'course' => ['nullable', 'string', 'max:100'],
            'verify' => ['boolean'],
        ]);

        $added = 0;
        User::voters()->where('is_active', true)
            ->when($data['course'] ?? null, fn ($q, $course) => $q->where('course', $course))
            ->chunkById(200, function ($voters) use ($election, $request, &$added) {
                foreach ($voters as $voter) {
                    $row = ElectionVoter::firstOrCreate(
                        ['election_id' => $election->id, 'user_id' => $voter->id],
                        ['is_verified' => $request->boolean('verify')],
                    );
                    $added += $row->wasRecentlyCreated ? 1 : 0;
                }
            });

        $this->audit->log('election_voters.added', $election, "{$added} voter(s) added", ['course' => $data['course'] ?? 'all']);

        return back()->with('status', "{$added} voter(s) added to the voter list.");
    }

    public function update(Request $request, Election $election, ElectionVoter $electionVoter): RedirectResponse
    {
        abort_unless($electionVoter->election_id === $election->id, 404);
        $data = $request->validate(['is_verified' => ['required', 'boolean']]);

        if ($electionVoter->has_voted && ! $data['is_verified']) {
            return back()->with('error', 'This voter has already voted; verification can no longer be removed.');
        }

        $electionVoter->update(['is_verified' => $data['is_verified']]);
        $this->audit->log('election_voter.verification', $electionVoter, ($data['is_verified'] ? 'verified ' : 'unverified ').$electionVoter->user->student_id);

        return back()->with('status', 'Verification updated.');
    }

    public function verifyAll(Election $election): RedirectResponse
    {
        $count = $election->electionVoters()->where('is_verified', false)->update(['is_verified' => true]);
        $this->audit->log('election_voters.verify_all', $election, "{$count} verified");

        return back()->with('status', "{$count} voter(s) verified.");
    }

    public function destroy(Election $election, ElectionVoter $electionVoter): RedirectResponse
    {
        abort_unless($electionVoter->election_id === $election->id, 404);

        if ($electionVoter->has_voted) {
            return back()->with('error', 'A voter who has already voted cannot be removed from the list.');
        }

        $this->audit->log('election_voter.removed', $election, $electionVoter->user->student_id);
        $electionVoter->delete();

        return back()->with('status', 'Voter removed from this election.');
    }
}
