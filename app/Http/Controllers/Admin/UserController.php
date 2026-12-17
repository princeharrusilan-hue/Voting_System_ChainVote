<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff accounts (Admin, COMELEC). Voters are managed in VoterController.
 */
class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.users.index', ['users' => User::staff()->orderBy('role')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => 'comelec', 'is_active' => true])]);
    }

    public function store(StaffUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated() + [
            'is_active' => $request->boolean('is_active', true),
            'must_change_password' => true,
        ]);
        $this->audit->log('staff.created', $user, "{$user->email} ({$user->role->value})");

        return redirect()->route('admin.users.index')->with('status', 'Staff account created. They must change the password at first login.');
    }

    public function edit(User $user): View
    {
        abort_if($user->isVoter(), 404);

        return view('admin.users.form', ['user' => $user]);
    }

    public function update(StaffUserRequest $request, User $user): RedirectResponse
    {
        abort_if($user->isVoter(), 404);

        $data = $request->safe()->except('password');
        $data['is_active'] = $request->boolean('is_active');

        // Never lock yourself out.
        if ($user->is($request->user())) {
            $data['role'] = $user->role->value;
            $data['is_active'] = true;
        }

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
            $data['must_change_password'] = ! $user->is($request->user());
        }

        $user->update($data);
        $this->audit->log('staff.updated', $user, $user->email, ['password_reset' => $request->filled('password')]);

        return redirect()->route('admin.users.index')->with('status', 'Staff account updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isVoter(), 404);

        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $this->audit->log('staff.deleted', $user, $user->email);
        $user->delete();

        return back()->with('status', 'Staff account deleted.');
    }
}
