<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\Faq;
use App\Models\ChatLog;
use App\Services\Voting\ElectionLifecycle;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ElectionLifecycle $lifecycle): View
    {
        $elections = Election::real()->whereIn('status', ['draft', 'active'])->withCount('candidates')->get()
            ->reject(fn (Election $election) => $lifecycle->closeIfExpired($election));
        [$open, $planned] = $elections->partition(fn (Election $election) => $election->isOpen());

        return view('comelec.dashboard', [
            'chatToday' => ChatLog::where('created_at', '>=', now()->startOfDay())->count(),
            'faqCount' => Faq::count(),
            'open' => $open->sortBy('end_at'),
            'planned' => $planned->sortBy('start_at'),
        ]);
    }
}
