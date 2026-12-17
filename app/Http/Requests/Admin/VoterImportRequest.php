<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class VoterImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['csv', 'txt'])->max(config('voting.uploads.csv_max_kb'))],
            'election_id' => ['nullable', 'integer', 'exists:elections,id'],
            'auto_verify' => ['boolean'],
        ];
    }
}
