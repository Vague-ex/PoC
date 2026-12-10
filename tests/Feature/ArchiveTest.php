<?php

namespace Tests\Feature;

use App\Models\Paper;
use App\Models\SearchTerm;
use App\Models\User;
use Database\Seeders\AssetDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Laravel equivalent of the proof of concept's selfcheck.php: the behaviour
 * that cannot be judged by looking at a page, because a wrong answer still looks
 * like an answer.
 */
class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AssetDemoSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    /* ── public access (Objective 2) ─────────────────────────────────── */

    public function test_a_guest_can_read_the_archive_without_an_account(): void
    {
        $this->get('/')->assertOk()->assertSee('approved holdings');
        $this->get('/search')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertHeader('content-type', 'application/xml; charset=utf-8');
    }

    public function test_a_guest_can_read_the_description_of_a_withheld_holding(): void
    {
        $withheld = Paper::approved()->where('access_level', 'withheld')->firstOrFail();

        $this->get(route('record', $withheld))
            ->assertOk()
            ->assertSee($withheld->title)
            ->assertSee('To request a copy', false);
    }

    public function test_every_approved_record_emits_harvestable_metadata(): void
    {
        $paper = Paper::approved()->firstOrFail();

        $this->get(route('record', $paper))
            ->assertSee('DC.title', false)
            ->assertSee('citation_author', false)
            /* The description is free; the document is not. Saying otherwise sends
               a harvester's users into a sign-in wall. */
            ->assertSee('"isAccessibleForFree": false', false);
    }

    /* ── tiered release (Objective 2) ────────────────────────────────── */

    public function test_a_full_document_is_released_only_to_the_right_people(): void
    {
        $restricted = Paper::approved()->where('access_level', 'restricted')->firstOrFail();
        $withheld   = Paper::approved()->where('access_level', 'withheld')->firstOrFail();

        $this->get(route('download', $restricted))->assertRedirect(route('login'));
        $this->get(route('download', $withheld))->assertRedirect(route('login'));

        $this->actingAs($this->user('student'))
            ->get(route('download', $restricted))->assertOk();
        $this->actingAs($this->user('student'))
            ->get(route('download', $withheld))->assertForbidden();
        $this->actingAs($this->user('faculty'))
            ->get(route('download', $withheld))->assertForbidden();
        $this->actingAs($this->user('admin'))
            ->get(route('download', $withheld))->assertOk();
    }

    /* ── search filtering (Objective 2) ──────────────────────────────── */

    public function test_filters_narrow_the_result_set_and_combine(): void
    {
        $all      = Paper::approved()->count();
        $byYear   = Paper::approved()->filtered(['year' => 2022])->count();
        $byBoth   = Paper::approved()->filtered([
            'year' => 2022, 'college' => 'College of Information and Computing Sciences',
        ])->count();

        $this->assertGreaterThan($byYear, $all, 'a year filter should narrow the set');
        $this->assertGreaterThan($byBoth, $byYear, 'two filters should narrow it further');
        $this->assertSame(0, Paper::approved()->filtered(['year' => 1999])->count());
    }

    /* ── deposit (Objective 2) ───────────────────────────────────────── */

    private function depositPayload(string $title): array
    {
        return [
            'title' => $title, 'authors' => 'A Student', 'adviser' => 'An Adviser',
            'abstract' => 'A study deposited by the test suite.', 'year_published' => 2025,
            'category' => 'Technological', 'campus' => 'Aparri',
            'college' => 'College of Arts and Sciences', 'subject_area' => 'Information Systems',
            'access_level' => 'restricted', 'consent' => '1',
        ];
    }

    public function test_a_deposit_records_its_origin_and_waits_for_approval(): void
    {
        $before = Paper::count();

        $this->actingAs($this->user('student'))
            ->post('/deposit', $this->depositPayload('Seagrass Cover in the Cagayan Estuary'))
            ->assertRedirect(route('publications'));

        $paper = Paper::where('title', 'Seagrass Cover in the Cagayan Estuary')->firstOrFail();

        $this->assertSame($before + 1, Paper::count());
        /* A student cannot publish straight to the archive, whatever they post. */
        $this->assertSame('pending', $paper->status);
        $this->assertSame('Aparri', $paper->campus);
        $this->assertSame($this->user('student')->id, $paper->submitted_by);
    }

    public function test_a_deposit_missing_required_fields_or_consent_is_refused(): void
    {
        $before = Paper::count();

        $this->actingAs($this->user('admin'))
            ->post('/deposit', ['title' => '', 'authors' => '', 'adviser' => '', 'abstract' => ''])
            ->assertSessionHasErrors(['title', 'authors', 'adviser', 'abstract']);

        $noConsent = $this->depositPayload('Rainfall Patterns Over Northern Cagayan');
        unset($noConsent['consent']);
        $this->actingAs($this->user('admin'))->post('/deposit', $noConsent)
            ->assertSessionHasErrors('consent');

        $this->assertSame($before, Paper::count(), 'nothing invalid may reach the archive');
    }

    /* ── role boundary (Objective 2) ─────────────────────────────────── */

    public function test_pages_admit_only_the_roles_they_declare(): void
    {
        foreach (['/dashboard', '/reports', '/backups', '/logs'] as $page) {
            $this->actingAs($this->user('student'))->get($page)->assertForbidden();
        }

        foreach (['/backups', '/logs'] as $page) {
            $this->actingAs($this->user('faculty'))->get($page)->assertForbidden();
        }

        $this->actingAs($this->user('faculty'))->get('/dashboard')->assertOk();
        $this->actingAs($this->user('admin'))->get('/logs')->assertOk();
    }

    public function test_signing_in_sends_each_role_somewhere_it_is_allowed(): void
    {
        $this->post('/login', ['email' => 'student@csu.edu.ph', 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@csu.edu.ph', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }
    /* ── the approval queue (regressions) ────────────────────────────── */

    public function test_a_research_teacher_can_preview_a_paper_awaiting_approval(): void
    {
        $pending = Paper::pending()->firstOrFail();

        /* The queue asks a research teacher to approve this paper, so the record
           it links to has to open for them. */
        $this->actingAs($this->user('faculty'))->get(route('record', $pending))
            ->assertOk()->assertSee($pending->title);

        /* A depositor may follow their own submission; nobody else may read it
           before it is approved. */
        $this->actingAs($this->user('student'))->get(route('record', $pending))->assertNotFound();
        $this->get(route('record', $pending))->assertNotFound();
    }

    public function test_previewing_the_queue_does_not_count_as_a_public_view(): void
    {
        $pending = Paper::pending()->firstOrFail();
        $before  = $pending->views;

        $this->actingAs($this->user('faculty'))->get(route('record', $pending))->assertOk();

        $this->assertSame($before, $pending->fresh()->views);
    }

    public function test_a_deposited_document_can_be_downloaded(): void
    {
        Storage::fake('deposits');

        $this->actingAs($this->user('faculty'))->post('/deposit', [
            ...$this->depositPayload('Shoreline Change Along the Cagayan Coast'),
            'document' => new UploadedFile(
                database_path('seeders/stubs/sample.pdf'), 'thesis.pdf', 'application/pdf', null, true
            ),
        ])->assertRedirect(route('publications'));

        $paper = Paper::where('title', 'Shoreline Change Along the Cagayan Coast')->firstOrFail();
        $paper->update(['status' => 'approved']);

        /* The deposit lands under the disk's own folder, not beside it. */
        $this->assertNotSame('sample.pdf', $paper->file_path);
        Storage::disk('deposits')->assertExists($paper->file_path);

        /* The deposit is written to the deposits disk, which adds a folder of its
           own. Reading it back from a hand-built path lost that folder and 404'd. */
        $this->actingAs($this->user('faculty'))->get(route('download', $paper))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
    /* ── returning a submission ──────────────────────────────────────── */

    public function test_a_research_teacher_can_return_a_submission_instead_of_deleting_it(): void
    {
        $pending = Paper::pending()->firstOrFail();

        $this->actingAs($this->user('faculty'))
            ->post(route('papers.reject', $pending), ['remarks' => 'Abstract is missing its findings.'])
            ->assertRedirect();

        $pending->refresh();
        $this->assertSame('rejected', $pending->status);
        $this->assertSame('Abstract is missing its findings.', $pending->remarks);

        /* The queue renders for staff, dialog and all. */
        $this->actingAs($this->user('faculty'))->get('/publications')
            ->assertOk()->assertSee('Return')->assertSee('<dialog', false);

        /* The work survives and the depositor can still read it and the reason. */
        $this->assertDatabaseHas('papers', ['id' => $pending->id]);
        $this->actingAs($this->user('student'))->get('/publications')->assertOk();

        /* Returning is not publishing: the archive must not list it. */
        $this->get(route('record', $pending))->assertNotFound();
        $this->assertFalse(Paper::approved()->whereKey($pending->id)->exists());
    }

    public function test_a_returned_submission_can_still_be_approved_later(): void
    {
        $paper = Paper::pending()->firstOrFail();

        $this->actingAs($this->user('faculty'))
            ->post(route('papers.reject', $paper), ['remarks' => 'Adviser not named.']);
        $this->actingAs($this->user('faculty'))->post(route('papers.approve', $paper));

        $paper->refresh();
        $this->assertSame('approved', $paper->status);
        /* The answered reason must not follow it into the archive. */
        $this->assertSame('', $paper->remarks);
    }

    public function test_returning_requires_a_reason_and_students_may_not_do_it(): void
    {
        $paper = Paper::pending()->firstOrFail();

        $this->actingAs($this->user('faculty'))
            ->post(route('papers.reject', $paper), ['remarks' => ''])
            ->assertSessionHasErrors('remarks');

        $this->actingAs($this->user('student'))
            ->post(route('papers.reject', $paper), ['remarks' => 'no'])
            ->assertForbidden();

        $this->assertSame('pending', $paper->fresh()->status);
    }

    public function test_an_overlong_search_is_recorded_rather_than_failing(): void
    {
        /* The column holds 160 characters under a strict connection, so an
           unbounded term would abort the search itself. */
        $term = str_repeat('a', 400);

        $this->get('/search?q=' . $term)->assertOk();

        $this->assertSame(160, strlen(SearchTerm::latest('id')->firstOrFail()->term));
    }
}
