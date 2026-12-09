<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\Paper;
use App\Models\SearchTerm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    /** The v1 dashboard, with the v2 indicators added beneath it. */
    public function dashboard()
    {
        $top = fn (string $column) => Paper::approved()
            ->orderByDesc($column)->limit(4)->get(['id', 'title', $column]);

        return view('dashboard', [
            'title'       => 'Dashboard',
            'papers'      => Paper::count(),
            'pending'     => Paper::pending()->count(),
            'users'       => User::count(),
            'views'       => Paper::sum('views'),
            'downloads'   => Paper::sum('downloads'),
            'likes'       => Paper::sum('likes'),
            'approved'    => Paper::approved()->count(),
            'withheld'    => Paper::approved()->where('access_level', 'withheld')->count(),
            'campuses'    => Paper::distinct()->count('campus'),
            'byCategory'  => Paper::select('category', DB::raw('SUM(views) as v'))
                                  ->groupBy('category')->orderByDesc('v')->get(),
            'downloaded'  => $top('downloads'),
            'viewed'      => $top('views'),
            'liked'       => $top('likes'),
            'searched'    => SearchTerm::select('term', DB::raw('COUNT(*) as n'))
                                  ->groupBy('term')->orderByDesc('n')->limit(4)->get(),
            'lastBackup'  => Backup::latest()->first(),
        ]);
    }

    /** The approval queue, re-checking each pending submission for duplicates. */
    public function publications()
    {
        $user = auth()->user();

        $papers = $user->isStaff()
            ? Paper::orderByRaw("status = 'approved'")->latest('created_at')->get()
            : Paper::where('submitted_by', $user->id)->orderBy('status')->latest('created_at')->get();

        return view('papers.publications', [
            'title'   => $user->isStaff() ? 'All Publications' : 'My Deposits',
            'wide'    => true,
            'papers'  => $papers,
            'ownOnly' => ! $user->isStaff(),
        ]);
    }

    public function approve(Paper $paper)
    {
        /* Approving clears any earlier reason, so a published holding never
           carries the remarks of a rejection it has since answered. */
        $paper->update(['status' => 'approved', 'remarks' => '']);
        ActivityLog::record('approved a research paper');

        return back()->with('success', 'Holding approved and published to the archive.');
    }

    /**
     * Declining a submission without destroying it. Remove deletes the record and
     * tells the depositor nothing; this returns the work with a reason and leaves
     * it open to approval once the reason is answered.
     */
    public function reject(Request $request, Paper $paper)
    {
        $data = $request->validate([
            'remarks' => ['required', 'string', 'max:300'],
        ]);

        $paper->update(['status' => 'rejected', 'remarks' => $data['remarks']]);
        ActivityLog::record('returned a research paper to its depositor');

        return back()->with('warn', 'Holding returned to the depositor with your remarks.');
    }

    public function destroy(Paper $paper)
    {
        $paper->delete();
        ActivityLog::record('removed a research paper');

        return back()->with('warn', 'Holding removed.');
    }

    /**
     * Outcome 3 - archive composition. Possible only because deposit captures
     * origin; v1 recorded none of these fields.
     */
    public function reports(Request $request)
    {
        $dimensions = [
            'college'        => 'College',
            'campus'         => 'Campus of origin',
            'subject_area'   => 'Subject area',
            'year_published' => 'Year published',
            'access_level'   => 'Access level',
        ];

        $compose = fn (string $column) => Paper::approved()
            ->select($column . ' as k', DB::raw('COUNT(*) as n'),
                     DB::raw("SUM(access_level <> 'withheld') as releasable"),
                     DB::raw('SUM(downloads) as downloads'))
            ->groupBy($column)->orderByDesc('n')->orderBy('k')->get();

        if ($column = $request->query('export')) {
            abort_unless(array_key_exists($column, $dimensions), 404);
            ActivityLog::record('exported the archive composition report by ' . $column);

            $rows = $compose($column);
            return response()->streamDownload(function () use ($rows, $dimensions, $column) {
                $out = fopen('php://output', 'w');
                fputcsv($out, [$dimensions[$column], 'Holdings', 'Full document releasable', 'Downloads']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r->k, $r->n, $r->releasable, $r->downloads]);
                }
                fclose($out);
            }, 'asset-composition-' . $column . '-' . date('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
        }

        return view('reports', [
            'title'      => 'Archive Composition',
            'wide'       => true,
            'total'      => Paper::approved()->count(),
            'dimensions' => $dimensions,
            'composed'   => collect($dimensions)->mapWithKeys(fn ($l, $c) => [$c => $compose($c)]),
            'quarters'   => $this->depositsByQuarter(),
        ]);
    }

    private function depositsByQuarter()
    {
        $quarter = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y', created_at) || ' Q' || ((CAST(strftime('%m', created_at) AS INTEGER) + 2) / 3)"
            : "CONCAT(YEAR(created_at), ' Q', QUARTER(created_at))";

        return Paper::approved()
            ->select(DB::raw($quarter . ' as k'), DB::raw('COUNT(*) as n'))
            ->groupBy(DB::raw($quarter))
            ->orderBy(DB::raw('MIN(created_at)'))
            ->get();
    }

    /** The audit trail, retained from v1 and extended. */
    public function logs()
    {
        return view('admin.logs', [
            'title' => 'System Logs',
            'wide'  => true,
            'logs'  => ActivityLog::latest('created_at')->latest('id')->limit(200)->get(),
        ]);
    }
}
