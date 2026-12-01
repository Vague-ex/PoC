# ASSET v2 — Enhancement of a Web-Based Research Archiving System

Trix Justin A. Aguilar · BSIS 4B · MANACQ 413

An enhancement of **ASSET**, the research archiving system built for Cagayan State
University – Aparri Campus by Tindoc et al. (2023). Version 1 stored undergraduate
theses for one campus behind a login. This project adds five functions it did not have:
scheduled backup with verified restoration, search filtering, record origin tracking,
duplicate detection, and public record descriptions that external search services can find.

## Layout

```
/            Laravel 12 application (in progress)
/poc         plain-PHP proof of concept — the working specification
/docs-output generated .docx deliverables (not committed)
```

The proof of concept came first. It implements all five functions and is the source of
every screenshot in the proposal documents. The Laravel application is the deliverable;
the PoC is the specification it is built from.

ASSET v1's source code was never published — the journal article contains seven
screenshots and no repository — so the v1 screens in `poc/` are reproductions built from
those figures, not the original codebase.

## Running the Laravel application

Requires PHP 8.2+, Composer, and MySQL.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Then open <http://127.0.0.1:8000>. Set the database name in `.env` first; the seeder
creates 16 holdings across seven campuses.

## Running the proof of concept

Requires PHP and MySQL. From the repository root:

```bash
php -S localhost:8080 -t poc
```

Open <http://localhost:8080/install.php> once to create and seed its database, then
<http://localhost:8080/>. Re-running `install.php` resets it to a clean state.

Demo accounts, password `password` for all:

| Email | Role |
|---|---|
| `admin@csu.edu.ph` | administrator |
| `faculty@csu.edu.ph` | research teacher |
| `student@csu.edu.ph` | student researcher |

## Checking the proof of concept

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
