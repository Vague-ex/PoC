<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Paper;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Database\Seeders\AssetDemoSeeder as Ref;

/**
 * Objective 2 - record origin tracking and duplicate detection. Origin is
 * prefilled from the depositor's account so the fields are populated as a matter
 * of course; duplicates are reported before the record is accepted.
 */
class DepositController extends Controller
{
    public function create()
    {
        return view('papers.deposit', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'          => ['required', 'string', 'max:300'],
            'authors'        => ['required', 'string', 'max:400'],
            'co_authors'     => ['nullable', 'string', 'max:400'],
            'adviser'        => ['required', 'string', 'max:160'],
            'kw1'            => ['nullable', 'string', 'max:80'],
            'kw2'            => ['nullable', 'string', 'max:80'],
            'kw3'            => ['nullable', 'string', 'max:80'],
            'year_published' => ['required', 'integer', 'min:1980', 'max:' . (date('Y') + 1)],
            'agency'         => ['nullable', 'string', 'max:160'],
            'category'       => ['required', 'in:' . implode(',', Ref::CATEGORIES)],
            'campus'         => ['required', 'in:' . implode(',', Ref::CAMPUSES)],
            'college'        => ['required', 'in:' . implode(',', Ref::COLLEGES)],
            'subject_area'   => ['required', 'in:' . implode(',', Ref::SUBJECT_AREAS)],
            'access_level'   => ['required', 'in:restricted,withheld'],
            'abstract'       => ['required', 'string'],
            'consent'        => ['accepted'],
            /* Only the bytes decide: a file claiming to be a PDF is not enough. */
            'document'       => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:20480'],
        ]);

        $duplicates = Paper::findDuplicates($data['title']);

        if ($duplicates && ! $request->boolean('confirm_distinct')) {
            return back()->withInput()
                ->with('duplicates', $duplicates)
                ->withErrors(['title' => 'A similar title already exists in the archive. Review the matches below.']);
        }

        $path = 'sample.pdf';
        if ($request->hasFile('document')) {
            /* The stored name is ours and always ends .pdf; nothing the browser
               sent decides where the file lands or what it is called. */
            $path = basename($request->file('document')->store('', 'deposits'));
        }

        $paper = Paper::create([
            ...collect($data)->except(['kw1', 'kw2', 'kw3', 'consent', 'document'])->all(),
            'keywords'     => implode(', ', array_filter([$data['kw1'] ?? '', $data['kw2'] ?? '', $data['kw3'] ?? ''])),
            'file_path'    => $path,
            'status'       => $request->user()->isAdmin() ? 'approved' : 'pending',
            'submitted_by' => $request->user()->id,
        ]);

        ActivityLog::record('added new research paper "' . \Str::limit($paper->title, 60) . '"');

        return redirect()->route('publications')->with('success', $request->user()->isAdmin()
            ? 'Holding deposited and approved.'
            : 'Holding deposited. It is queued for adviser approval.');
    }

    private function formData(): array
    {
        return [
            'title'    => 'Submit a Paper',
            'campuses' => Ref::CAMPUSES,
            'colleges' => Ref::COLLEGES,
            'subjects' => Ref::SUBJECT_AREAS,
            'cats'     => Ref::CATEGORIES,
        ];
    }
}
