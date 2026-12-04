# Project review notes

This was a documentation review of the PHP source, configuration loader, SQL dump, styling, local helper scripts, Git tracking, logos, and existing screenshots. Application logic, database schema, and existing records were not changed. No seeder or account-registration action was executed.

## Verified scope

The two account roles are administrator and alumnus. `dashboard.php` checks the administrator session; `alumni_profile.php` checks the alumni session and scopes profile/program operations to the signed-in alumni ID. Login checks administrator credentials before alumni credentials. The database stores administrators, alumni, and a one-to-many collection of alumni programs.

The application implements analytics, registry filtering and deletion, alumni registration, photo management, employment updates, program addition/removal, certificate previews, and testimonials. No password-change/reset interface, email verification, export module, or automated test suite was found.

Analytics are summaries of stored declarations, not independent employment or certificate verification. The program chart selects at most eight program groups. TESDA chart counts are derived from joined program rows, rather than necessarily one count per alumnus. Live registry filtering replaces table rows; it does not refresh dashboard counters or charts.

## Security and privacy findings

- **Registry endpoint:** `fetch_alumni.php` includes the database connection but does not check administrator authentication before returning names, contact information, testimonials, and certificate paths. The guard on `dashboard.php` does not protect direct endpoint requests.
- **Incomplete CSRF protection:** login, alumni registration, and the local admin-registration helper check tokens. Alumni profile POST operations lack those checks. Alumni/program deletion uses GET requests without CSRF validation.
- **Initial passwords:** alumni registration derives the initial password predictably from the surname and displays it after registration. No forced password change or reset flow was found. Bcrypt storage does not address predictability of the initial password.
- **Local helper exposure:** `register_admin.php` has no administrator-access guard; its CSRF token does not restrict who may create an account. `seeder.php` has no authentication guard and writes alumni/program records and upload files. Git ignoring a script does not stop a web server from serving it. Neither helper was executed during this review.
- **Uploads:** file checks use extensions and size limits; no content/MIME validation or authenticated file-delivery handler was found. Files are linked directly under the web root. Upload paths contain identifying name components. Administrator deletion removes database records but does not clean up related uploaded files.
- **Browser rendering:** some database-derived values are inserted into JavaScript template strings or `innerHTML`, including certificate titles and alumni names in dashboard dialogs. Context-appropriate escaping needs review; HTML escaping in attributes alone does not guarantee safety when a decoded value is later inserted as HTML.
- **Configuration and SQL:** `.env` contains local database settings and is ignored by Git. Values are intentionally omitted here. The tracked `sop_alumni.sql` contains an administrator bcrypt hash. Review and replace that account before reuse; do not publish additional database dumps containing credentials or personal records.
- **Existing personal assets:** `uploads/` and the existing registry/profile screenshots contain personal-looking filenames or fields. Their provenance and consent were not established. These files were not added to the new screenshot gallery. The original `screenshots/` directory is currently untracked and should be reviewed before any future commit. The seeder's apparent sample identities and contact numbers should also be reviewed before publication.

These findings are observations from source inspection, not a penetration test. They remain unresolved because the task was limited to documentation.

## Setup and verification limits

- PHP CLI 8.2.12, `mysqli`, and `mysqlnd` were available; all 11 local PHP files passed `php -l`.
- No Composer/npm manifest or existing license file was found. No dependencies were installed or license added.
- At review time, no listener was found on local ports 80, 443, or 3306. No database import, credential change, or end-to-end run was performed. Installation instructions were checked against configuration, SQL, and code paths, but have not been executed end to end.
- `register_admin.php` is ignored and absent from tracked source; `seeder.php` and its default images are currently untracked. The README setup uses the imported administrator row instead of relying on these helpers.
- The SQL dump records PHP 8.2.12 and MariaDB 10.4.32. No broader supported-version declaration was found.
- The expansion of “SOP” and any official institutional endorsement were not established by project documentation; the README retains the existing EARIST–SOP branding without expanding it.
- Two existing interface images were visually reviewed and copied without alteration. The analytics image contains aggregate values and a generic administrator label; the login image has empty fields. Their capture history and underlying dataset were not independently verified. Original dimensions differ, and the analytics capture cuts off the lower charts. No new screenshots were captured.
