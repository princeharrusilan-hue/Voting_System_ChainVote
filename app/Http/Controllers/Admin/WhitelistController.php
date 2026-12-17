<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkRemovalRequest;
use App\Http\Requests\Admin\WhitelistRequest;
use App\Models\WhitelistEntry;
use App\Services\AuditLogger;
use App\Services\StudentRemovalPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The voter whitelist: who may create their own account.
 */
class WhitelistController extends Controller
{
    private const HEADER = ['student_id', 'full_name', 'email', 'course', 'year_level'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        $entries = $this->matchingEntries($search, $status)->with('user')
            ->orderBy('full_name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.whitelist.index', [
            'entries' => $entries,
            'search' => $search,
            'status' => $status,
            'stats' => [
                'total' => WhitelistEntry::count(),
                'claimed' => WhitelistEntry::whereNotNull('user_id')->count(),
            ],
        ]);
    }

    public function reviewRemoval(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        return StudentRemovalPreview::review($request, 'whitelist', $this->matchingEntries($search, $status)->unclaimed(),
            ['q' => $search, 'status' => $status]);
    }

    private function matchingEntries(string $search, string $status): Builder
    {
        return WhitelistEntry::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('student_id', 'like', "%{$search}%")))
            ->when($status === 'claimed', fn ($q) => $q->whereNotNull('user_id'))
            ->when($status === 'unclaimed', fn ($q) => $q->whereNull('user_id'));
    }

    public function create(): View
    {
        return view('admin.whitelist.form', ['entry' => new WhitelistEntry]);
    }

    public function store(WhitelistRequest $request): RedirectResponse
    {
        $entry = WhitelistEntry::create($request->validated() + ['added_by' => $request->user()->id]);
        $this->audit->log('whitelist.added', $entry, "{$entry->student_id} {$entry->full_name}");

        return redirect()->route('admin.whitelist.index')->with('status', "{$entry->full_name} added to the whitelist.");
    }

    public function edit(WhitelistEntry $whitelist): View
    {
        return view('admin.whitelist.form', ['entry' => $whitelist]);
    }

    public function update(WhitelistRequest $request, WhitelistEntry $whitelist): RedirectResponse
    {
        if ($whitelist->isClaimed()) {
            return back()->with('error', 'This entry was already used to create an account. Edit the voter account instead.');
        }

        $whitelist->update($request->validated());
        $this->audit->log('whitelist.updated', $whitelist, $whitelist->student_id);

        return redirect()->route('admin.whitelist.index')->with('status', 'Whitelist entry updated.');
    }

    public function destroy(WhitelistEntry $whitelist): RedirectResponse
    {
        return DB::transaction(function () use ($whitelist) {
            $entry = WhitelistEntry::lockForUpdate()->findOrFail($whitelist->id);
            if ($entry->isClaimed()) {
                return back()->with('error', 'This entry was already used to create an account and cannot be removed.');
            }

            $this->removeEntry($entry);

            return back()->with('status', 'Removed from the whitelist.');
        }, 3);
    }

    public function destroySelected(BulkRemovalRequest $request): RedirectResponse
    {
        $count = DB::transaction(function () use ($request) {
            return $request->eachSelected(WhitelistEntry::unclaimed(), function (WhitelistEntry $entry) {
                $this->removeEntry($entry);

                return 'deleted';
            });
        }, 3);

        return redirect()->route('admin.whitelist.index', $request->only('q', 'status'))
            ->with('status', "Whitelist entries removed: {$count}.");
    }

    private function removeEntry(WhitelistEntry $entry): void
    {
        $this->audit->log('whitelist.removed', $entry, $entry->student_id);
        $entry->delete();
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::HEADER);
            fputcsv($out, ['2023-12345', 'Juan Dela Cruz', '', 'BSIT', '3']);
            fclose($out);
        }, 'whitelist-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', File::types(['csv', 'txt'])->max(config('voting.uploads.csv_max_kb'))]]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle) ?: []);
        if (array_diff(['student_id', 'full_name'], $header)) {
            fclose($handle);

            return back()->withErrors(['file' => 'The CSV needs at least these columns: student_id,full_name (optional: email,course,year_level).']);
        }

        $added = $skipped = 0;
        $errors = [];
        $line = 1;

        DB::transaction(function () use ($handle, $header, $request, &$added, &$skipped, &$errors, &$line) {
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $data = array_map(fn ($v) => trim((string) $v), array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), '')));
                $data = array_intersect_key($data, array_flip(self::HEADER));

                if (WhitelistEntry::where('student_id', $data['student_id'] ?? '')->exists()) {
                    $skipped++;

                    continue;
                }

                $v = Validator::make($data, [
                    'student_id' => ['required', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
                    'full_name' => ['required', 'max:150'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'course' => ['nullable', 'max:100'],
                    'year_level' => ['nullable', 'max:20'],
                ]);
                if ($v->fails()) {
                    $errors[] = "Line {$line}: ".implode(' ', $v->errors()->all());

                    continue;
                }

                WhitelistEntry::create(array_map(fn ($x) => $x === '' ? null : $x, $v->validated()) + ['added_by' => $request->user()->id]);
                $added++;
            }
        });
        fclose($handle);

        $this->audit->log('whitelist.imported', null, "{$added} added, {$skipped} already listed", ['errors' => count($errors)]);

        return redirect()->route('admin.whitelist.index')
            ->with('status', "{$added} name(s) added to the whitelist, {$skipped} already listed.")
            ->with('import_errors', $errors);
    }
}
