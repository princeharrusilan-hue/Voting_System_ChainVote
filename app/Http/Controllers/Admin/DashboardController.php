<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ElectionLifecycle $lifecycle): View
    {
        $elections = Election::real()->whereIn('status', ['active', 'draft'])->get()
            ->reject(fn (Election $election) => $lifecycle->closeIfExpired($election));
        [$open, $planned] = $elections->partition(fn (Election $election) => $election->isOpen());

        return view('admin.dashboard', ['elections' => $open->sortBy('end_at')->concat($planned->sortBy('start_at'))]);
    }
}
