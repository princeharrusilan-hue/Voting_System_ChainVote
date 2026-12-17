<?php

namespace Database\Seeders;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Services\Blockchain\Blockchain;
use App\Services\Voting\BallotService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The live demo election: active for the next 6 days, 5 positions
 * (including Senator with 4 winners),
 * full candidate profiles, 38 verified voters (2 left unverified on
 * purpose), and 10 ballots already cast so the explorer has blocks.
 * voter1..voter30 have NOT voted, so you can vote with them in the demo.
 */
class ElectionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@chainvote.test')->first();

        $election = Election::create([
            'title' => 'Student Council General Election 2026',
            'description' => 'Annual election of the Student Council executive officers for A.Y. 2026-2027.',
            'start_at' => now()->subDay()->startOfHour(),
            'end_at' => now()->addDays(6)->setTime(17, 0),
            'status' => ElectionStatus::Active,
            'background_theme' => 'blue-gradient',
            'created_by' => $admin?->id,
        ]);

        foreach ($this->ballot() as $order => $position) {
            $p = $election->positions()->create([
                'title' => $position['title'],
                'seats' => $position['seats'] ?? 1,
                'sort_order' => $order + 1,
                'allow_abstain' => true,
            ]);

            foreach ($position['candidates'] as $number => $c) {
                $photo = null;
                if ($position['title'] === 'Senator') {
                    $filename = 'senator-'.($number + 1).'.webp';
                    $photo = 'candidates/demo-'.$filename;
                    Storage::disk('public')->put($photo, file_get_contents(database_path('seeders/portraits/'.$filename)));
                }
                $candidate = $p->candidates()->create([
                    'photo_path' => $photo,
                    'ballot_number' => $number + 1,
                    'name' => $c['name'],
                    'course' => $c['course'],
                    'year_level' => $c['year'],
                ]);

                foreach ($c['experiences'] as $i => [$title, $org, $year]) {
                    $candidate->experiences()->create(['title' => $title, 'organization' => $org, 'year' => $year, 'sort_order' => $i]);
                }
                foreach ($c['platforms'] as $i => [$title, $description]) {
                    $candidate->platforms()->create(['title' => $title, 'description' => $description, 'sort_order' => $i]);
                }
                if (isset($c['favor'])) {
                    $candidate->stanceMedia()->create([
                        'favor_text' => implode("\n", $c['favor']),
                        'against_text' => implode("\n", $c['against']),
                        'uploaded_by' => $admin?->id,
                    ]);
                }
                if (isset($c['theme'])) {
                    $candidate->viewSetting()->create(['background_theme' => $c['theme']]);
                }
            }
        }

        SamplePresidentPortraits::addToElection($election->id);

        // Eligibility: everyone verified except voters 39 and 40.
        User::voters()->orderBy('id')->get()->each(function (User $voter, int $i) use ($election) {
            ElectionVoter::create([
                'election_id' => $election->id,
                'user_id' => $voter->id,
                'is_verified' => $i < UserSeeder::VOTER_COUNT - 2,
            ]);
        });

        app(Blockchain::class)->ensureGenesis($election);

        // Voters 31-38 cast sample ballots through the real voting service
        // (8 ballots: one block of the default size is not reached, so they
        // are sealed by the force seal below to give the explorer content).
        $service = app(BallotService::class);
        $positions = $election->positions()->with('candidates')->get();

        User::voters()->orderBy('id')->skip(30)->take(8)->get()->each(function (User $voter) use ($service, $election, $positions) {
            $selections = [];
            foreach ($positions as $position) {
                $selections[$position->id] = random_int(1, 12) === 1
                    ? []
                    : $position->candidates->random(random_int(1, $position->seats))->pluck('id')->sort()->values()->all();
            }
            $service->cast($voter, $election, $selections);
        });

        app(Blockchain::class)->seal($election, force: true);
    }

    private function ballot(): array
    {
        return [
            [
                'title' => 'President',
                'candidates' => [
                    [
                        'name' => 'Andrea Mae Villanueva', 'course' => 'BSIT', 'year' => '4',
                        'experiences' => [
                            ['Vice President', 'Student Council', '2025-2026'],
                            ['President', 'Junior IT Society', '2024-2025'],
                            ['Volunteer Coordinator', 'Campus Outreach Program', '2023-2024'],
                        ],
                        'platforms' => [
                            ['Open Council Budget', 'Publish every council expense monthly on the student portal and the bulletin board.'],
                            ['Study Spaces', 'Extend library and laboratory hours during midterm and final exam weeks.'],
                            ['Org Support Desk', 'One office to help student organizations with permits, venues and funding requests.'],
                        ],
                        'favor' => ['Has served as Vice President and knows the council\'s current projects', 'Specific, measurable budget transparency plan'],
                        'against' => ['Extended lab hours need approval and funding from the administration', 'Several projects compete for the same limited budget'],
                        'theme' => 'blue-gradient',
                    ],
                    [
                        'name' => 'Joshua Ramirez', 'course' => 'BSCS', 'year' => '3',
                        'experiences' => [
                            ['Secretary', 'Computer Science Guild', '2025-2026'],
                            ['Team Lead', 'Regional Hackathon', '2025'],
                        ],
                        'platforms' => [
                            ['Student Feedback App', 'A simple app where students can report campus concerns and track responses.'],
                            ['Free Printing Quota', 'Negotiate a small free printing allowance per semester for every student.'],
                        ],
                        'favor' => ['Technical background suited to building the feedback app', 'Addresses an everyday student cost'],
                        'against' => ['Less council experience than other candidates', 'Printing quota depends on a vendor agreement'],
                    ],
                    [
                        'name' => 'Patricia Lim', 'course' => 'BSEd', 'year' => '4',
                        'experiences' => [
                            ['Treasurer', 'Student Council', '2025-2026'],
                            ['Chairperson', 'Education Students Association', '2024-2025'],
                        ],
                        'platforms' => [
                            ['Mental Health Week', 'A yearly week of free counseling sessions, talks and rest activities.'],
                            ['Scholarship Board', 'One board listing every internal and external scholarship with deadlines.'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Vice President',
                'candidates' => [
                    [
                        'name' => 'Carlo Mendoza', 'course' => 'BSBA', 'year' => '3',
                        'experiences' => [['Business Manager', 'Entrepreneurship Club', '2025-2026']],
                        'platforms' => [
                            ['Campus Bazaar', 'A monthly bazaar that lets student entrepreneurs sell on campus.'],
                            ['Council Office Hours', 'Fixed weekly hours when any student can meet council officers.'],
                        ],
                    ],
                    [
                        'name' => 'Bea Santos', 'course' => 'BSHM', 'year' => '3',
                        'experiences' => [
                            ['Events Head', 'Hospitality Management Society', '2025-2026'],
                            ['Committee Member', 'University Week', '2024'],
                        ],
                        'platforms' => [
                            ['Inclusive Events', 'Make every council event accessible to students with disabilities.'],
                            ['Clean Canteen Drive', 'Work with canteen staff on cleaner dining areas and fair prices.'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Senator',
                'seats' => 4,
                'candidates' => [
                    ['name' => 'Aaron Bautista', 'favor' => ['A published grading calendar'], 'against' => ['Posting grades alongside student names'], 'course' => 'BSIT', 'year' => '3', 'experiences' => [['Class President', 'BSIT 3-2', '2025-2026']], 'platforms' => [['Faster Grade Release', 'Push for posting of grades within two weeks after finals.']]],
                    ['name' => 'Bianca Flores', 'favor' => ['Free shared books in every college'], 'against' => ['Charging students to borrow donated books'], 'course' => 'BSEd', 'year' => '2', 'experiences' => [['Volunteer', 'Literacy Outreach', '2025']], 'platforms' => [['Reading Corners', 'Small reading corners in every college building.']]],
                    ['name' => 'Cedric Ramos', 'favor' => ['A public map of Wi-Fi coverage'], 'against' => ['Tracking individual browsing histories'], 'course' => 'BSCS', 'year' => '3', 'experiences' => [['Webmaster', 'Computer Science Guild', '2025-2026']], 'platforms' => [['Campus Wi-Fi Map', 'Publish where Wi-Fi works best and report dead zones.']]],
                    ['name' => 'Danica Aquino', 'favor' => ['Optional low-cost events'], 'against' => ['Unannounced compulsory event fees'], 'course' => 'BSHM', 'year' => '4', 'experiences' => [['Secretary', 'Hospitality Management Society', '2024-2025']], 'platforms' => [['Fair Event Fees', 'Cap student fees for council-run events.']]],
                    ['name' => 'Elijah Navarro', 'favor' => ['Meal discounts open to all students'], 'against' => ['Exclusive deals with a single vendor'], 'course' => 'BSBA', 'year' => '2', 'experiences' => [['Treasurer', 'Entrepreneurship Club', '2025-2026']], 'platforms' => [['Student Discounts', 'Partner with nearby shops for student discounts.']]],
                    ['name' => 'Faith Ocampo', 'favor' => ['Free small-group study sessions'], 'against' => ['Requiring tutors to work during exams'], 'course' => 'BSIT', 'year' => '2', 'experiences' => [['Committee Head', 'Junior IT Society', '2025-2026']], 'platforms' => [['Peer Tutoring', 'Free peer tutoring for first-year core subjects.']]],
                    ['name' => 'Gino Valdez', 'favor' => ['Free equipment lending with a school ID'], 'against' => ['Limiting equipment to varsity athletes'], 'course' => 'BSCS', 'year' => '4', 'experiences' => [['Varsity Captain', 'Chess Team', '2024-2026']], 'platforms' => [['Sports Equipment Lending', 'Let students borrow sports equipment with a school ID.']]],
                ],
            ],
            [
                'title' => 'Secretary',
                'candidates' => [
                    [
                        'name' => 'Kristine Dela Cruz', 'course' => 'BSIT', 'year' => '2',
                        'experiences' => [['Class Secretary', 'BSIT 2-1', '2025-2026']],
                        'platforms' => [['Public Minutes', 'Post the minutes of every council meeting within one week.']],
                    ],
                    [
                        'name' => 'Miguel Torres', 'course' => 'BSCS', 'year' => '2',
                        'experiences' => [['Documentation Head', 'Computer Science Guild', '2025-2026']],
                        'platforms' => [['Digital Records', 'Move council records to an organised shared archive.']],
                    ],
                ],
            ],
            [
                'title' => 'Treasurer',
                'candidates' => [
                    [
                        'name' => 'Angelica Reyes', 'course' => 'BSBA', 'year' => '3',
                        'experiences' => [['Auditor', 'Junior Finance Association', '2025-2026']],
                        'platforms' => [['Quarterly Audits', 'Independent student auditors check council funds every quarter.']],
                    ],
                    [
                        'name' => 'Paolo Garcia', 'course' => 'BSIT', 'year' => '3',
                        'experiences' => [['Treasurer', 'Junior IT Society', '2025-2026']],
                        'platforms' => [['Cashless Collections', 'Accept GCash and Maya for event fees with official e-receipts.']],
                    ],
                ],
            ],
        ];
    }
}
