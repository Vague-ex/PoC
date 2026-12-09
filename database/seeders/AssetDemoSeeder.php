<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Paper;
use App\Models\SearchTerm;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Demonstration data, ported from the proof of concept's install.php.
 *
 * The seed is composed so every function has something to act on: holdings span
 * seven campuses, seven colleges, nine subject areas and five years, and carry
 * both access levels. Two submissions are left pending so the approval queue has
 * something to act on.
 */
class AssetDemoSeeder extends Seeder
{
    public const CAMPUSES = ['Aparri', 'Andrews', 'Carig', 'Gonzaga', 'Lal-lo', 'Lasam', 'Piat', 'Sanchez Mira'];

    public const COLLEGES = [
        'College of Information and Computing Sciences',
        'College of Teacher Education',
        'College of Business Entrepreneurship and Accountancy',
        'College of Fisheries and Aquatic Sciences',
        'College of Arts and Sciences',
        'College of Hospitality Management',
        'College of Industrial Technology',
    ];

    public const SUBJECT_AREAS = [
        'Information Systems', 'Software Engineering', 'Education', 'Business and Management',
        'Fisheries and Aquaculture', 'Natural Sciences', 'Hospitality and Tourism',
        'Industrial Technology', 'Public Health',
    ];

    /** Retained from v1: the three broad categories recorded at deposit. */
    public const CATEGORIES = ['Social', 'Experimental', 'Technological'];

    public function run(): void
    {
        $this->writePlaceholderDocument();

        DB::table('logs')->delete();
        DB::table('searches')->delete();
        DB::table('backups')->delete();
        DB::table('papers')->delete();
        User::query()->delete();

        $users = collect([
            ['Franksel Tindoc Jr.', 'admin@csu.edu.ph',   'admin',   'Aparri', self::COLLEGES[0]],
            ['Billy Javier, PhD',   'faculty@csu.edu.ph', 'faculty', 'Aparri', self::COLLEGES[0]],
            ['Jonalyn Salem',       'student@csu.edu.ph', 'student', 'Aparri', self::COLLEGES[0]],
            ['Rogiefel Torres',     'torres@csu.edu.ph',  'faculty', 'Carig',  self::COLLEGES[1]],
        ])->map(fn ($u) => User::create([
            'name' => $u[0], 'email' => $u[1], 'password' => 'password',
            'role' => $u[2], 'campus' => $u[3], 'college' => $u[4],
        ]));

        $faculty = $users[1];

        /* title, authors, co-authors, adviser, keywords, year, category,
           campus, college index, subject area index, access level, status */
        $seed = [
            ['Grocery Ordering and Delivering System', 'Athena Erika B. Enriquez, Tea P. Latila', 'Kiezie C. Villaspir, Riza E. Umengan', 'Jhunrey C. Ordiuxo', 'ecommerce, logistics, web', 2022, 'Technological', 'Aparri', 0, 0, 'restricted', 'approved'],
            ['Student Events Monitoring System', 'Arjunifer R. Arellano, Ronaliza G. Guibani', 'Jamaica P. Parto', 'Iolani A. Silvestre', 'monitoring, events, attendance', 2022, 'Technological', 'Aparri', 0, 0, 'restricted', 'approved'],
            ['Profiling System for Barangay Residents', 'Bautista, Gaspar', '', 'Billy Javier, PhD', 'profiling, barangay, records', 2021, 'Technological', 'Aparri', 0, 0, 'restricted', 'approved'],
            ['Web-Based Research Archiving System for Undergraduate Theses', 'Franksel P. Tindoc Jr., Rogiefel G. Torres', 'Key Ann C. Corpuz', 'Leo P. Paliuanan', 'archiving, repository, laravel', 2023, 'Technological', 'Aparri', 0, 1, 'restricted', 'approved'],
            ['Reading Comprehension of Grade 7 Learners in Modular Instruction', 'Maria L. Bagayan', 'Jerome T. Cabantac', 'Julieta Babas, EdD', 'reading, modular, literacy', 2021, 'Social', 'Aparri', 1, 2, 'restricted', 'approved'],
            ['Teaching Strategies in Mathematics During Blended Learning', 'Nilo R. Aggabao', '', 'Julieta Babas, EdD', 'mathematics, blended learning', 2022, 'Social', 'Lal-lo', 1, 2, 'restricted', 'approved'],
            /* A study conducted among minors - the clearest reason an adviser withholds a document. */
            ['Financial Literacy Among Senior High School Students', 'Kristine Joy A. Manuel', 'Paulo S. Ramos', 'Simeon Rabanal Jr., PhD', 'finance, literacy, youth', 2023, 'Social', 'Aparri', 2, 3, 'withheld', 'approved'],
            ['Inventory Management Practices of Micro Enterprises in Aparri', 'Rhea Mae C. Ruiz', '', 'Simeon Rabanal Jr., PhD', 'inventory, msme, management', 2020, 'Social', 'Aparri', 2, 3, 'restricted', 'approved'],
            ['Growth Performance of Tilapia Fingerlings Fed with Moringa Meal', 'Jerico P. Tumaliuan', 'Angela D. Battung', 'Leo P. Paliuanan', 'aquaculture, tilapia, feeds', 2022, 'Experimental', 'Aparri', 3, 4, 'restricted', 'approved'],
            ['Water Quality Assessment of the Cagayan River Estuary', 'Angela D. Battung', '', 'Leo P. Paliuanan', 'water quality, estuary, ecology', 2023, 'Experimental', 'Aparri', 3, 4, 'withheld', 'approved'],
            ['Antibacterial Activity of Guava Leaf Extract on Staphylococcus aureus', 'Mark Cedric L. Pagulayan', 'Hazel Ann V. Baquiran', 'Billy Javier, PhD', 'antibacterial, extract, microbiology', 2021, 'Experimental', 'Sanchez Mira', 4, 5, 'restricted', 'approved'],
            ['Solar Powered Water Pump for Small Scale Farming', 'Dennis R. Taguiam', '', 'Iolani A. Silvestre', 'solar, irrigation, renewable', 2023, 'Experimental', 'Piat', 6, 8, 'restricted', 'approved'],
            ['Guest Satisfaction in Budget Accommodations in Cagayan', 'Lovely Grace M. Tuddao', 'Shiela Mae R. Agustin', 'Julieta Babas, EdD', 'tourism, hospitality, satisfaction', 2022, 'Social', 'Gonzaga', 5, 6, 'restricted', 'approved'],
            ['Nutrient Content of Locally Produced Rice Bran', 'Hazel Ann V. Baquiran', '', 'Leo P. Paliuanan', 'nutrition, rice bran, analysis', 2020, 'Experimental', 'Lasam', 4, 5, 'restricted', 'approved'],
            ['Mobile Based Attendance System Using QR Codes', 'Jhon Patrick C. Baggay', 'Kyle Vincent A. Lasam', 'Billy Javier, PhD', 'qr code, attendance, mobile', 2024, 'Technological', 'Aparri', 0, 0, 'restricted', 'pending'],
            /* A second campus's submission, left pending for the approval queue. */
            ['Grocery Ordering and Delivery System', 'Mark A. Dela Cruz', '', 'Jhunrey C. Ordiuxo', 'ecommerce, delivery', 2023, 'Technological', 'Carig', 1, 1, 'restricted', 'pending'],
        ];

        /* Every seeded holding points at one placeholder document. storage/ is
           ignored by git, so without this the download link 404s on a fresh clone
           and the fault looks like the download code again. */
        Storage::disk('deposits')->put('sample.pdf', file_get_contents(__DIR__ . '/stubs/sample.pdf'));

        foreach ($seed as $i => $s) {
            Paper::create([
                'title'          => $s[0],
                'authors'        => $s[1],
                'co_authors'     => $s[2],
                'adviser'        => $s[3],
                'keywords'       => $s[4],
                'year_published' => $s[5],
                'category'       => $s[6],
                'campus'         => $s[7],
                'college'        => self::COLLEGES[$s[8]],
                'subject_area'   => self::SUBJECT_AREAS[$s[9]],
                'access_level'   => $s[10],
                'status'         => $s[11],
                'abstract'       => "This study examined {$s[0]}. The research was conducted at Cagayan State University - {$s[7]} Campus and employed a descriptive-developmental design. Findings indicate that the approach addressed the problems identified in the existing practice and was rated acceptable by the intended respondents. The study recommends adoption and further evaluation in a wider institutional setting.",
                'file_path'      => 'sample.pdf',
                'submitted_by'   => $faculty->id,
            ])->forceFill([
                'views'      => random_int(5, 180),
                'downloads'  => random_int(0, 40),
                'likes'      => random_int(0, 25),
                'created_at' => now()->subDays(($i + 1) * 23),
            ])->save();
        }

        foreach (['research archiving', 'tilapia', 'attendance system', 'ISO 25010',
                  'financial literacy', 'research archiving', 'tilapia', 'research archiving'] as $term) {
            SearchTerm::create(['term' => $term]);
        }

        foreach ([
            [1, 'Franksel Tindoc Jr.', 'logged in'],
            [1, 'Franksel Tindoc Jr.', 'approved a research paper'],
            [2, 'Billy Javier, PhD',   'added new research paper'],
            [3, 'Jonalyn Salem',       'downloaded a full document'],
            [1, 'Franksel Tindoc Jr.', 'ran a verified backup'],
        ] as $entry) {
            ActivityLog::create([
                'user_id' => $users[$entry[0] - 1]->id,
                'name'    => $entry[1],
                'action'  => $entry[2],
            ]);
        }
    }

    /**
     * The seeded holdings all point at one placeholder document so the gated
     * download has something real to deliver. It is written here rather than
     * committed, because the repository excludes PDFs: a deposited document is
     * archive content, not source.
     */
    private function writePlaceholderDocument(): void
    {
        $path = storage_path('app/private/sample.pdf');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        if (is_file($path)) {
            return;
        }

        $body = 'BT /F1 13 Tf 56 740 Td (ASSET v2 - placeholder full document) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R '
                . '/Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($body) . " >>\nstream\n" . $body . "\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }
        $start = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n"
              . $start . "\n%%EOF";

        file_put_contents($path, $pdf);
    }
}
