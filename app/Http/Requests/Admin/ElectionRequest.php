<?php

namespace App\Http\Requests\Admin;

use App\Enums\BackgroundTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ElectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'background_theme' => ['required', Rule::enum(BackgroundTheme::class)->except($this->route('election')?->background_theme === BackgroundTheme::Custom ? [] : [BackgroundTheme::Custom])],
        ];
    }
}
