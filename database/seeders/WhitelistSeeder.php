<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WhitelistEntry;
use Illuminate\Database\Seeder;

/**
 * The voter whitelist, as if imported from the registrar.
 *  - The 40 seeded voters are listed and already claimed.
 *  - 10 more students (2023-10041 to 2023-10050) are listed but have not
 *    signed up yet, so self-registration can be demonstrated, e.g.
 *    student ID 2023-10041, full name "Lara Mae Castillo".
 */
class WhitelistSeeder extends Seeder
{
    public const UNCLAIMED = [
        ['2023-10041', 'Lara Mae Castillo', 'BSIT', '2'],
        ['2023-10042', 'Renz Aguilar', 'BSCS', '1'],
        ['2023-10043', 'Sofia Dizon', 'BSEd', '3'],
        ['2023-10044', 'Miguel Pascual', 'BSBA', '2'],
        ['2023-10045', 'Ysabel Morales', 'BSHM', '1'],
        ['2023-10046', 'Nathaniel Cruz', 'BSIT', '4'],
        ['2023-10047', 'Jessa Mae Rivera', 'BSCS', '2'],
        ['2023-10048', 'Kyle Fernandez', 'BSEd', '1'],
        ['2023-10049', 'Andrei Salazar', 'BSBA', '3'],
        ['2023-10050', 'Patricia Gomez', 'BSHM', '2'],
    ];

    public function run(): void
    {
        User::voters()->orderBy('id')->get()->each(fn (User $voter) => WhitelistEntry::create([
            'student_id' => $voter->student_id,
            'full_name' => $voter->name,
            'course' => $voter->course,
            'year_level' => $voter->year_level,
            'user_id' => $voter->id,
            'claimed_at' => now(),
        ]));

        foreach (self::UNCLAIMED as [$studentId, $name, $course, $year]) {
            WhitelistEntry::create(['student_id' => $studentId, 'full_name' => $name, 'course' => $course, 'year_level' => $year]);
        }
    }
}
