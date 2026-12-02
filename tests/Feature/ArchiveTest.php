<?php

namespace Tests\Feature;

use App\Models\Paper;
use App\Models\User;
use Database\Seeders\AssetDemoSeeder;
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

    /* ── duplicate detection (Objective 2) ───────────────────────────── */

    public function test_duplicate_detection_flags_near_matches_but_not_unrelated_work(): void
    {
        $existing = Paper::firstOrFail();

        $hits = Paper::findDuplicates($existing->title);
        $this->assertNotEmpty($hits);
        $this->assertSame(100.0, (float) $hits[0]->similarity);

        /* Punctuation and case must not defeat it. */
        $this->assertNotEmpty(Paper::findDuplicates(strtoupper($existing->title) . '!!'));

        $this->assertEmpty(Paper::findDuplicates('Zygomorphic Lattice Dynamics in Cold Plasma'));
    }

    public function test_a_duplicate_deposit_is_held_until_confirmed(): void
    {
        $existing = Paper::firstOrFail();
        $before   = Paper::count();

        $payload = [
            'title' => $existing->title, 'authors' => 'Someone Else', 'adviser' => 'An Adviser',
            'abstract' => 'A study that happens to share a title.', 'year_published' => 2025,
            'category' => 'Technological', 'campus' => 'Aparri',
            'college' => 'College of Arts and Sciences', 'subject_area' => 'Information Systems',
            'access_level' => 'restricted', 'consent' => '1',
        ];

        $this->actingAs($this->user('admin'))->post('/deposit', $payload)
            ->assertSessionHasErrors('title');
        $this->assertSame($before, Paper::count(), 'a flagged deposit must not be saved');

        $this->actingAs($this->user('admin'))
            ->post('/deposit', $payload + ['confirm_distinct' => '1'])
            ->assertRedirect(route('publications'));
        $this->assertSame($before + 1, Paper::count(), 'confirming should let it through');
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
}
