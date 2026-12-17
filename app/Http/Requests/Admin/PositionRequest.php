<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $electionId = $this->route('election')?->id ?? $this->route('position')?->election_id;

        return [
            'title' => [
                'required', 'string', 'max:100',
                Rule::unique('positions')->where('election_id', $electionId)->ignore($this->route('position')),
            ],
            'seats' => ['required', 'integer', 'min:1', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'allow_abstain' => ['boolean'],
        ];
    }
}
