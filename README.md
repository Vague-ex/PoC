# ASSET v2 — Enhancement of a Web-Based Research Archiving System

Trix Justin A. Aguilar · BSIS 4B · MANACQ 413

An enhancement of **ASSET**, the research archiving system built for Cagayan State
University – Aparri Campus by Tindoc et al. (2023). Version 1 stored undergraduate
theses for one campus behind a login. This project adds five functions it did not have:
scheduled backup with verified restoration, search filtering, record origin tracking,
duplicate detection, and public record descriptions that external search services can find.

## Layout

```
/            Laravel 12 application — the deliverable
/poc         plain-PHP proof of concept — the specification it was built from
/docs-output generated .docx deliverables (not committed)
```

The proof of concept came first. It implements all five functions and is the source of
every screenshot in the proposal documents. Both are kept: the PoC is what the documents
describe, the Laravel application is what was built from it.

ASSET v1's source code was never published — the journal article contains seven
screenshots and no repository — so the v1 screens are reproductions built from those
figures, not the original codebase.

## Running the Laravel application

Requires **PHP 8.2+ and Composer.**
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Then open <http://127.0.0.1:8000>.

It runs on SQLite by default, so `migrate` creates the database as a file inside the
project and the seeder loads 16 holdings across seven campuses, seven colleges and nine
subject areas. There is nothing to install or start first.

### Running it on MySQL instead

The deployed system uses MySQL, and the application runs on either. To switch, uncomment
the five `DB_` lines in `.env` and set `DB_CONNECTION=mysql`. Start MySQL first; if the
database does not exist, `migrate` offers to create it — answer yes.

Everything behaves identically on both. Where the two differ in SQL — the fulltext index,
the quarterly grouping in the composition report, and the way the backup reads a table's
definition — the code handles each driver explicitly.

### Pages

| Page | Open to |
|---|---|
| Home, Search, Record, `sitemap.xml` | anyone, no account needed |
| Login, Register, My Profile | — |
| Submit a Paper, Publications | any signed-in user |
| Dashboard, Archive Composition | research teachers and administrators |
| Backup & Restoration, System Logs | administrators |

### Demo accounts

Password is `password` for all three. The same accounts exist in both applications.

| Email | Role |
|---|---|
| `admin@csu.edu.ph` | administrator |
| `faculty@csu.edu.ph` | research teacher |
| `student@csu.edu.ph` | student researcher |

## Running the POC

The PoC is plain PHP with no framework and no dependencies. From the repository root:

```bash
php -S localhost:8080 -t poc
```

Open <http://localhost:8080/install.php> once to create and seed its database, then
<http://localhost:8080/>. Re-running `install.php` resets it to a clean state.

It uses its own database, `asset_v2`, so the two applications never tread on each other.

```bash
php poc/selfcheck.php
```

20 assertions covering duplicate detection, the tiered-access rule, deposited-file
validation, and the backup → verify → restore cycle. It runs against the live database
and leaves it as it found it.

## Not in this repository

`vendor/` and `.env` are excluded deliberately — the first is rebuilt by
`composer install`, the second holds credentials. Generated `.docx` deliverables and
deposited PDFs are excluded too; both are produced rather than authored.
