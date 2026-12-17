<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\ScheduleRequest;
use App\Models\Election;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function edit(Election $election): View
    {
        abort_if($election->is_demo, 404);
        Gate::authorize('editSchedule', $election);

        return view('comelec.schedule', ['election' => $election]);
    }

    public function update(ScheduleRequest $request, Election $election, AuditLogger $audit): RedirectResponse
    {
        $before = [$election->start_at->toDateTimeString(), $election->end_at->toDateTimeString()];
        $election->update($request->validated());

        $audit->log('election.schedule_changed', $election, $election->title, [
            'before' => $before,
            'after' => [$election->start_at->toDateTimeString(), $election->end_at->toDateTimeString()],
        ]);

        return back()->with('status', 'Schedule saved.');
    }
}
