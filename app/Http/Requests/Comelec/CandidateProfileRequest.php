<?php

namespace App\Http\Requests\Comelec;

use Illuminate\Validation\Rule;

class CandidateProfileRequest extends ThemeRequest
{
    public function rules(): array
    {
        $candidate = $this->route('candidate');

        return [
            ...parent::rules(),
            ...(new StanceMediaRequest)->rules(),
            'revision' => ['required', 'string', 'size:64'],
            'complete' => ['accepted'],
            'remove_image' => ['sometimes', 'boolean'],
            'platforms' => ['sometimes', 'array'],
            'platforms.*' => ['array:id,title,description'],
            'platforms.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('candidate_platforms', 'id')->where('candidate_id', $candidate->id)],
            'platforms.*.title' => ['required', 'string', 'max:150'],
            'platforms.*.description' => ['nullable', 'string', 'max:1000'],
            'experiences' => ['sometimes', 'array'],
            'experiences.*' => ['array:id,title,organization,year'],
            'experiences.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('candidate_experiences', 'id')->where('candidate_id', $candidate->id)],
            'experiences.*.title' => ['required', 'string', 'max:150'],
            'experiences.*.organization' => ['nullable', 'string', 'max:150'],
            'experiences.*.year' => ['nullable', 'string', 'max:20'],
        ];
    }
}
