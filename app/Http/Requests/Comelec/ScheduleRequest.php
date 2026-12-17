<?php

namespace App\Http\Requests\Comelec;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('editSchedule', $this->route('election'));
    }

    public function rules(): array
    {
        $election = $this->route('election');

        $start = ['required', 'date'];
        // Once voting has started, the start time can no longer be moved.
        if ($election?->isActive() && ! $election->hasNotStarted()) {
            $start[] = 'date_equals:'.$election->start_at->format('Y-m-d H:i');
        }

        return [
            'start_at' => $start,
            'end_at' => ['required', 'date', 'after:start_at', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return ['start_at.date_equals' => 'Voting has already started, so the start time cannot be changed.'];
    }
}
