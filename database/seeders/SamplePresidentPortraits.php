<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SamplePresidentPortraits
{
    /** Only supply portraits for the three named profiles from the sample ballot. */
    public static function addToElection(int $electionId): void
    {
        $portraits = [
            1 => ['Andrea Mae Villanueva', 'BSIT', '4'],
            2 => ['Joshua Ramirez', 'BSCS', '3'],
            3 => ['Patricia Lim', 'BSEd', '4'],
        ];

        $candidates = DB::table('candidates')
            ->join('positions', 'candidates.position_id', '=', 'positions.id')
            ->where('positions.election_id', $electionId)
            ->where('positions.title', 'President')
            ->whereNull('candidates.photo_path')
            ->get(['candidates.id', 'ballot_number', 'name', 'course', 'year_level']);

        foreach ($candidates as $candidate) {
            $number = $candidate->ballot_number;
            if (($portraits[$number] ?? null) !== [$candidate->name, $candidate->course, (string) $candidate->year_level]) {
                continue;
            }

            $path = "candidates/sample-president-{$candidate->id}-{$number}.webp";
            $image = file_get_contents(database_path("seeders/portraits/president-{$number}.webp"));
            if ($image === false || ! Storage::disk('public')->put($path, $image)) {
                throw new RuntimeException('Could not save the sample President portrait.');
            }
            DB::table('candidates')->where('id', $candidate->id)->whereNull('photo_path')->update(['photo_path' => $path]);
        }
    }
}
