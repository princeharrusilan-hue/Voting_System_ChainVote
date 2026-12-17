<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkRemovalRequest;
use App\Http\Requests\Admin\VoterRequest;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Models\WhitelistEntry;
use App\Services\AuditLogger;
use App\Services\StudentRemovalPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VoterController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $voters = $this->matchingVoters($search)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.voters.index', ['voters' => $voters, 'search' => $search]);
    }

    public function reviewRemoval(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return StudentRemovalPreview::review($request, 'voters', $this->matchingVoters($search), ['q' => $search]);
    }

    private function matchingVoters(string $search): Builder
    {
        return User::voters()
            ->withExists(['electionVoters as has_cast_ballot' => fn ($q) => $q->where('has_voted', true)])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('student_id', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")));
    }

    public function create(): View
    {
        return view('admin.voters.form', ['voter' => new User(['is_active' => true]), 'elections' => $this->openElections()]);
    }

    public function store(VoterRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['password', 'election_id']);
        $temporary = $request->filled('password') ? null : Str::password((int) config('voting.temp_password_length'), symbols: false);

        $voter = User::create($data + [
            'role' => UserRole::Voter,
            'is_active' => $request->boolean('is_active', true),
            'password' => $request->input('password') ?: $temporary,
            'must_change_password' => true,
        ]);

        if ($request->filled('election_id')) {
            ElectionVoter::firstOrCreate(
                ['election_id' => $request->integer('election_id'), 'user_id' => $voter->id],
                ['is_verified' => true],
            );
        }

        $this->audit->log('voter.created', $voter, $voter->student_id);

        return redirect()->route('admin.voters.index')
            ->with('status', "Voter {$voter->name} added.")
            ->with('temporary_password', $temporary ? ['who' => $voter->student_id, 'password' => $temporary] : null);
    }

    public function edit(User $voter): View
    {
        abort_unless($voter->isVoter(), 404);

        return view('admin.voters.form', ['voter' => $voter, 'elections' => $this->openElections()]);
    }

    public function update(VoterRequest $request, User $voter): RedirectResponse
    {
        abort_unless($voter->isVoter(), 404);

        $data = $request->safe()->except(['password', 'election_id']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
            $data['must_change_password'] = true;
        }

        $voter->update($data);
        $this->audit->log('voter.updated', $voter, $voter->student_id, ['password_reset' => $request->filled('password')]);

        return redirect()->route('admin.voters.index')->with('status', 'Voter updated.');
    }

    public function destroy(User $voter): RedirectResponse
    {
        $outcome = DB::transaction(function () use ($voter) {
            $account = User::voters()->lockForUpdate()->findOrFail($voter->id);

            return $this->removeAccount($account, false);
        }, 3);

        return back()->with('status', $outcome !== 'deleted'
            ? 'This voter has already voted, so the account was deactivated instead of deleted.'
            : 'Voter deleted.');
    }

    public function destroySelected(BulkRemovalRequest $request): RedirectResponse
    {
        $counts = DB::transaction(function () use ($request) {
            $counts = ['deleted' => 0, 'deactivated' => 0, 'inactive' => 0];
            $request->eachSelected(User::voters(), function (User $voter) use ($request, &$counts) {
                $outcome = $this->removeAccount($voter, $request->boolean('remove_signup'));
                $counts[$outcome]++;

                return $outcome;
            });

            return $counts;
        }, 3);

        $message = "Voter accounts deleted: {$counts['deleted']}. Deactivated: {$counts['deactivated']}.";
        if ($counts['inactive']) {
            $message .= " Already inactive: {$counts['inactive']}.";
        }

        return redirect()->route('admin.voters.index', $request->only('q'))->with('status', $message);
    }

    private function removeAccount(User $voter, bool $removeSignup): string
    {
        // Casting locks the same eligibility row. Read it before deciding to delete its history.
        $entries = $voter->electionVoters()->orderBy('id')->lockForUpdate()->get(['id', 'has_voted']);
        if ($entries->contains('has_voted', true)) {
            if (! $voter->is_active) {
                return 'inactive';
            }
            $voter->update(['is_active' => false]);
            $this->audit->log('voter.deactivated', $voter, $voter->student_id);

            return 'deactivated';
        }

        if ($removeSignup) {
            $permissions = WhitelistEntry::where('user_id', $voter->id)
                ->orWhere(fn ($q) => $q->whereNull('user_id')->where('student_id', $voter->student_id))
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($permissions as $permission) {
                $this->audit->log('whitelist.removed', $permission, $permission->student_id);
                $permission->delete();
            }
        }

        $this->audit->log('voter.deleted', $voter, $voter->student_id);
        $voter->delete();

        return 'deleted';
    }

    private function openElections()
    {
        return Election::real()->whereIn('status', ['draft', 'active'])->orderBy('start_at')->get();
    }
}
