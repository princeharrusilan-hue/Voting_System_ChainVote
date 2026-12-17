<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Models\Ballot;
use App\Models\Election;
use App\Models\ElectionVoter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function __invoke(Request $request, Election $election): View|RedirectResponse
    {
        $voted = ElectionVoter::where('election_id', $election->id)
            ->where('user_id', $request->user()->id)
            ->where('has_voted', true)
            ->exists();

        if (! $voted) {
            return redirect()->route('voter.dashboard');
        }

        $receipt = $request->session()->pull("new_receipt.{$election->id}");
        $ballot = $receipt ? Ballot::with('block')->where('election_id', $election->id)->where('receipt_hash', $receipt)->first() : null;

        return view('voter.receipt', [
            'election' => $election,
            'receipt' => $receipt,
            'block' => $ballot?->block,
        ]);
    }
}
