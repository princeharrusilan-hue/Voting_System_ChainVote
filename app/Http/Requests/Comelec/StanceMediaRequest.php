<?php

namespace App\Http\Requests\Comelec;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StanceMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-candidate-content');
    }

    public function rules(): array
    {
        return [
            'image' => ['nullable', File::image()->types(config('voting.uploads.image_mimes'))->max(config('voting.uploads.stance_max_kb'))],
            'favor_text' => ['nullable', 'string', 'max:2000'],
            'against_text' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
