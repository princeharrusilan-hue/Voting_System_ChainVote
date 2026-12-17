<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts. CHANGE THESE PASSWORDS before any real use.
 *
 *   admin@chainvote.test     Admin@12345
 *   comelec@chainvote.test   Comelec@12345
 *   voter1..voter40@chainvote.test (or student IDs 2023-10001..2023-10040)   Voter@12345
 */
class UserSeeder extends Seeder
{
    public const VOTER_COUNT = 40;

    public function run(): void
    {
        User::create([
            'name' => 'System Administrator',
            'email' => 'admin@chainvote.test',
            'role' => UserRole::Admin,
            'password' => 'Admin@12345',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'COMELEC Chairperson',
            'email' => 'comelec@chainvote.test',
            'role' => UserRole::Comelec,
            'password' => 'Comelec@12345',
            'email_verified_at' => now(),
        ]);

        $first = ['Juan', 'Maria', 'Jose', 'Ana', 'Mark', 'Jasmine', 'Kevin', 'Nicole', 'John', 'Camille',
            'Paolo', 'Bianca', 'Rafael', 'Danica', 'Christian', 'Erika', 'Gabriel', 'Hazel', 'Ivan', 'Janelle'];
        $last = ['Santos', 'Reyes', 'Cruz', 'Bautista', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Villanueva', 'Ramos'];
        $courses = ['BSIT', 'BSCS', 'BSEd', 'BSBA', 'BSHM'];

        for ($i = 1; $i <= self::VOTER_COUNT; $i++) {
            User::create([
                'name' => $first[($i - 1) % count($first)].' '.$last[intdiv($i - 1, 4) % count($last)],
                'email' => "voter{$i}@chainvote.test",
                'student_id' => sprintf('2023-%05d', 10000 + $i),
                'course' => $courses[$i % count($courses)],
                'year_level' => (string) (($i % 4) + 1),
                'role' => UserRole::Voter,
                'password' => 'Voter@12345',
                'email_verified_at' => now(),
            ]);
        }
    }
}
