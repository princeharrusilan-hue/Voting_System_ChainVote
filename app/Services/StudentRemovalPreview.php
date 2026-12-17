<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentRemovalPreview
{
    public static function key(Request $request, string $resource, string $token): string
    {
        return "student-removal:{$request->user()->id}:{$resource}:{$token}";
    }

    public static function review(Request $request, string $resource, Builder $eligible, array $filters): View
    {
        $states = [];
        $counts = ['deleted' => 0, 'deactivated' => 0, 'inactive' => 0];

        foreach ($eligible->lazyById(500) as $record) {
            $outcome = 'deleted';
            if ($record instanceof User && $record->has_cast_ballot) {
                $outcome = $record->is_active ? 'deactivated' : 'inactive';
            }
            $states[$record->getKey()] = $outcome;
            $counts[$outcome]++;
        }

        $token = (string) Str::uuid();
        if ($states) {
            Cache::put(self::key($request, $resource, $token), $states, now()->addMinutes(30));
        }

        return view('admin.student-removal-review', compact('resource', 'filters', 'counts', 'token'));
    }
}
