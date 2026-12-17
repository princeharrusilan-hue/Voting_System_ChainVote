<?php

namespace App\Http\Requests\Comelec;

use App\Enums\BackgroundTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-candidate-content');
    }

    public function rules(): array
    {
        return [
            // "inherit" is only meaningful for a candidate (use the election theme).
            'background_theme' => ['required', Rule::in([...array_column(BackgroundTheme::cases(), 'value'), 'inherit'])],
            'background_image' => [
                Rule::requiredIf(fn () => $this->input('background_theme') === BackgroundTheme::Custom->value && ! $this->hasExistingImage()),
                'nullable',
                File::image()->types(config('voting.uploads.image_mimes'))->max(config('voting.uploads.background_max_kb')),
            ],
        ];
    }

    private function hasExistingImage(): bool
    {
        $candidate = $this->route('candidate');
        if ($candidate) {
            return (bool) $candidate->viewSetting?->custom_background_path;
        }

        return (bool) $this->route('election')?->custom_background_path;
    }
}
