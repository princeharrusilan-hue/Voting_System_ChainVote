<?php

namespace App\Http\Requests\Admin;

use App\Services\StudentRemovalPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkRemovalRequest extends FormRequest
{
    public function rules(): array
    {
        $supportsPreview = $this->routeIs('admin.voters.destroy-selected', 'admin.whitelist.destroy-selected');

        return [
            'preview' => $supportsPreview ? ['sometimes', 'required', 'uuid', 'prohibits:ids'] : ['prohibited'],
            'ids' => [$supportsPreview ? 'required_without:preview' : 'required', 'array', 'list', 'min:1'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'remove_signup' => ['sometimes', 'boolean'],
        ];
    }

    /** Apply the reviewed outcomes in the caller's transaction. */
    public function eachSelected(Builder $eligible, callable $remove): int
    {
        if (! $this->filled('preview')) {
            $rows = $this->lockedSelection($eligible);
            foreach ($rows as $row) {
                $remove($row);
            }

            return $rows->count();
        }

        $resource = $this->routeIs('admin.voters.destroy-selected') ? 'voters' : 'whitelist';
        $key = StudentRemovalPreview::key($this, $resource, $this->validated('preview'));
        $states = Cache::get($key);
        if (! $states) {
            throw ValidationException::withMessages(['preview' => 'This review expired or was already used. Review the current list again.']);
        }

        foreach (array_chunk(array_keys($states), 250) as $ids) {
            $rows = (clone $eligible)->whereIntegerInRaw('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($rows->count() !== count($ids)) {
                throw $this->outdatedReview();
            }
            foreach ($rows as $row) {
                if ($remove($row) !== $states[$row->getKey()]) {
                    throw $this->outdatedReview();
                }
            }
        }

        DB::afterCommit(fn () => Cache::forget($key));

        return count($states);
    }

    private function outdatedReview(): ValidationException
    {
        return ValidationException::withMessages(['preview' => 'Student records changed after your review. No changes were saved. Review the updated counts before confirming.']);
    }

    /** Lock the complete selection before any record is changed. Call inside a transaction. */
    public function lockedSelection(Builder $eligible): Collection
    {
        $ids = $this->validated('ids');
        $records = $eligible->whereKey($ids)->orderBy('id')->lockForUpdate()->get();

        if ($records->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => 'One or more selected records are no longer eligible. Refresh the list and select again.',
            ]);
        }

        return $records;
    }
}
