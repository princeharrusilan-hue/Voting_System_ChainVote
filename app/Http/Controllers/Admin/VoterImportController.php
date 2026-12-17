<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VoterImportRequest;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV import. Columns: student_id,name,email,course,year_level
 * New voters get a random temporary password (must change at first login).
 * The generated credentials can be downloaded ONCE right after the import.
 */
class VoterImportController extends Controller
{
    private const HEADER = ['student_id', 'name', 'email', 'course', 'year_level'];

    public function create(): View
    {
        return view('admin.voters.import', [
            'elections' => Election::real()->whereIn('status', ['draft', 'active'])->orderBy('start_at')->get(),
        ]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::HEADER);
            fputcsv($out, ['2023-12345', 'Juan Dela Cruz', 'juan.delacruz@school.edu.ph', 'BSIT', '3']);
            fclose($out);
        }, 'voters-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(VoterImportRequest $request, AuditLogger $audit): RedirectResponse
    {
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle) ?: []);

        if (array_diff(self::HEADER, $header)) {
            fclose($handle);

            return back()->withErrors(['file' => 'The CSV header must be: '.implode(',', self::HEADER)]);
        }

        $electionId = $request->integer('election_id') ?: null;
        $created = $linked = 0;
        $errors = [];
        $credentials = [];
        $line = 1;

        DB::transaction(function () use ($handle, $header, $electionId, $request, &$created, &$linked, &$errors, &$credentials, &$line) {
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue; // blank line
                }

                $data = array_map(fn ($v) => trim((string) $v), array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), '')));

                $existing = User::where('student_id', $data['student_id'])->first();

                if (! $existing) {
                    $v = Validator::make($data, [
                        'student_id' => ['required', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:users,student_id'],
                        'name' => ['required', 'max:150'],
                        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                        'course' => ['nullable', 'max:100'],
                        'year_level' => ['nullable', 'max:20'],
                    ]);

                    if ($v->fails()) {
                        $errors[] = "Line {$line}: ".implode(' ', $v->errors()->all());

                        continue;
                    }

                    $password = Str::password((int) config('voting.temp_password_length'), symbols: false);
                    $existing = User::create($v->validated() + [
                        'role' => UserRole::Voter,
                        'password' => $password,
                        'must_change_password' => true,
                        'is_active' => true,
                    ]);
                    $credentials[] = [$existing->student_id, $existing->name, $existing->email, $password];
                    $created++;
                } elseif (! $existing->isVoter()) {
                    $errors[] = "Line {$line}: {$data['student_id']} belongs to a staff account.";

                    continue;
                }

                if ($electionId) {
                    $ev = ElectionVoter::firstOrCreate(
                        ['election_id' => $electionId, 'user_id' => $existing->id],
                        ['is_verified' => $request->boolean('auto_verify')],
                    );
                    $linked += $ev->wasRecentlyCreated ? 1 : 0;
                }
            }
        });
        fclose($handle);

        // Kept encrypted in the session until downloaded once.
        if ($credentials) {
            $request->session()->put('import_credentials', encrypt($credentials));
        }

        $audit->log('voters.imported', null, "{$created} created, {$linked} linked", ['errors' => count($errors), 'election_id' => $electionId]);

        return redirect()->route('admin.voters.import')
            ->with('status', "{$created} new voter(s) created".($electionId ? ", {$linked} added to the election" : '').'.')
            ->with('import_errors', $errors)
            ->with('has_credentials', (bool) $credentials);
    }

    public function credentials(Request $request): StreamedResponse|RedirectResponse
    {
        $payload = $request->session()->pull('import_credentials');
        if (! $payload) {
            return redirect()->route('admin.voters.import')->with('error', 'Credentials can only be downloaded once, right after an import.');
        }

        $rows = decrypt($payload);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_id', 'name', 'email', 'temporary_password']);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'voter-credentials-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }
}
