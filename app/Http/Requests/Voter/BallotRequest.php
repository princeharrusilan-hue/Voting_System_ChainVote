<?php

namespace App\Http\Requests\Voter;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape check only; BallotService::normalizeSelections() verifies every
 * position and candidate belongs to this election.
 */
class BallotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isVoter();
    }

    protected function getRedirectUrl(): string
    {
        return route('ballot.create', $this->route('election'));
    }

    public function rules(): array
    {
        return [
            'selections' => ['required', 'array', 'max:50'],
            // A position is either one value (radio) or a list (checkboxes for
            // multi-winner positions). Each value is a candidate id or "abstain".
            'selections.*' => ['required'],
            'selections.*.*' => ['string', 'max:20', 'regex:/^(abstain|\d+)$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'selections.required' => 'Choose an answer for each office before reviewing your ballot.',
            'selections.*.required' => 'Choose an answer for this office.',
            'selections.array' => 'Review the offices on your ballot and submit your choices again.',
            'selections.max' => 'Review the offices on this ballot and try again.',
            'selections.*.*.string' => 'Choose from the candidates listed for this office.',
            'selections.*.*.max' => 'Choose from the candidates listed for this office.',
            'selections.*.*.regex' => 'Choose from the candidates listed for this office.',
        ];
    }
}
