<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class CandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $positionId = $this->route('position')?->id ?? $this->route('candidate')?->position_id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'party_list' => ['nullable', 'string', 'max:100'],
            'course' => ['nullable', 'string', 'max:100'],
            'year_level' => ['nullable', 'string', 'max:20'],
            'ballot_number' => [
                'required', 'integer', 'min:1', 'max:999',
                Rule::unique('candidates')->where('position_id', $positionId)->ignore($this->route('candidate')),
            ],
            'photo' => ['nullable', File::image()->types(config('voting.uploads.image_mimes'))->max(config('voting.uploads.photo_max_kb'))],
            'platform_title' => ['nullable', 'required_with:platform_description', 'string', 'max:150'],
            'platform_description' => ['nullable', 'string', 'max:1000'],
            'favor_text' => ['nullable', 'string', 'max:2000'],
            'against_text' => ['nullable', 'string', 'max:2000'],
            'remove_photo' => ['boolean'],
        ];
    }
}
