# CLAUDE.md

نظام ترحيل الطالبات — Student transport system. Laravel 13 + Filament 5 admin panel, Arabic/RTL UI,
plus a JSON API (`/api/v1`) for student and driver mobile apps.

Read this file first, then [docs/CODEMAP.md](docs/CODEMAP.md) for the file-by-file map and
"where do I change X" recipes.

---

## 1. Environment (read this before running anything)

**`php` resolves to Laragon PHP 8.3.30** — `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64` is on the
user PATH, so `php artisan ...` works directly. (`C:\xampp\php` sits in the *system* PATH but holds
no `php.exe`, so it never wins.)

If a shell still reports `php: command not found`, that shell was started before the PATH entry was
added — restart VS Code / the terminal, or use the fallbacks:

| Build | Path | Fallback var |
| --- | --- | --- |
| 8.3.30 (project default) | `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe` | `$env:PHP_BIN` |
| 8.4.23 (also runs fine) | `C:\laragon\bin\php\php-8.4-nts-x64\php.exe` | `$env:PHP_BIN_84` |

Both vars are defined in [.claude/settings.json](.claude/settings.json) and load on a fresh Claude
Code session: `& $env:PHP_BIN artisan test`.

Composer: `C:\composer\composer.bat` (also `C:\laragon\bin\composer\composer.phar`).
Node 24 / npm 11 are on PATH normally.

**MySQL is usually stopped.** Any DB-touching artisan command (`migrate`, `db:seed`,
`migrate:status`, `tinker` queries) fails with `SQLSTATE[HY000] [2002]` until Laragon's MySQL is
started. Tests do **not** need it — `phpunit.xml` forces `sqlite :memory:`.

App runs on `http://127.0.0.1:9000` (`APP_URL`). Locale `ar`, DB `bus` on MySQL 3306.

---

## 2. Commands

```powershell
# tests — always safe, no MySQL needed (18 tests, ~14s)
php artisan test
php artisan test --filter=DriverTrips        # single file/test

# serve (needs MySQL running)
php artisan serve --port=9000
npm run dev                                  # vite, separate terminal

# formatting — run before finishing a PHP change
php vendor/bin/pint --dirty

# schema / data (needs MySQL running)
php artisan migrate
php artisan db:seed
php artisan storage:link                     # already linked

# after touching routes/config/Filament discovery
php artisan optimize:clear
```

Seeded admin: **email `admin@example.com`**, password `password`, role `super_admin` (the seeder also
sets phone `01000000000`, but [AdminAuthController](app/Http/Controllers/AdminAuthController.php)
authenticates by **email**).

**The admin panel lives on a deliberately obscure path.** Both the Filament panel and its login page
read one value — `config('panel.path')` in [config/panel.php](config/panel.php), overridable with
`ADMIN_PANEL_PATH` in `.env`. Currently `rs-panel`, so:

| URL | What |
| --- | --- |
| `/rs-panel` | Filament panel (302s to login when unauthenticated) |
| `/rs-panel/login` | custom Blade login — **not** Filament's own page |
| `/admin`, `/admin/login` | **404** — no longer registered |

Rules when touching this: never link to the panel from any student-facing view (a `/admin` link in the
student topbar was the original leak); keep the login GET route named `filament.admin.auth.login`
(Filament's `Authenticate` middleware redirects to that name); keep the web.php routes registered
before Filament's panel routes so the custom login wins the URI match; and never print credentials on
the login page. Changing the path needs `php artisan optimize:clear`.

**First-run setup on a clean machine** (verified 2026-07-30): start Laragon (MySQL), then
`CREATE DATABASE bus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` — Laravel won't create it —
then `php artisan migrate --force && php artisan db:seed --force`. `mysql.exe` lives at
`C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe`, root user, empty password.

---

## 3. Domain model (one paragraph)

A `User` (with `phone`, `user_type`: student/driver/admin) owns at most one `Student` or one
`Driver`. A student applies for transport: picks `University` → `UniversityBranch` → `Area` →
`service_type` (ذهاب / عودة / ذهاب وعودة), drops a map pin (`latitude`/`longitude`), uploads a
landmark photo. Each `University` defines one or more `available_service_types` (outbound, return,
round trip). The student service options are restricted to that university's selection. The application moves
`draft|pending → approved|rejected|suspended` (`ApplicationStatus`) and carries `payment_status`
(`paid|unpaid|deferred`). **Each `Driver` serves exactly one `University`.**

**Approval is driven by the university, not by the admin clicking each row.** A `University` carries
one combined automatic-intake switch with an optional registration date window, applied by
[ApplicationIntake](app/Services/ApplicationIntake.php) the moment an application is *submitted*
(web `store`, API `submit`). `auto_approve` sets the status to `approved` and assigns the
least-loaded eligible driver via [DriverAssigner](app/Services/DriverAssigner.php); if every driver
is full the application **stays approved with `driver_id = null`** (find them with the
«مقبول بدون سائق» filter). Eligible applications also start at `deferred` instead of `unpaid`.
The per-row buttons in the students table are the manual override for universities that
don't auto-approve.

Drivers see their students whose payment is **`paid` or `deferred`** (never `unpaid`), ordered by
Haversine distance, and post `StudentTripStatus` rows — one per (student, trip_date, direction).

**Removed on 2026-08-01 — do not reintroduce:** the `transport_periods` table, the
`TransportPeriod` model/resource, `students.study_period`, `student_trip_statuses.period`, the
`StudyPeriod` enum (صباحي/مسائي), and `GET /api/v1/transport-periods`.

---

## 4. Conventions — follow these, do not invent a second pattern

**Arabic first.** Every user-facing string is Arabic: Filament `->label()`, `modelLabel`,
`navigationLabel`, `navigationGroup`, validation messages (custom message array in every
`validate()` call), notification titles, Blade copy. Never ship an English label into the admin
panel or student UI.

**Enums drive state.** All statuses live in `app/Enums/` as backed string enums. Enums shown in
Filament implement `Filament\Support\Contracts\HasLabel` with a `match` returning Arabic
(`ApplicationStatus`, `PaymentStatus`, `ServiceType`). The rest
(`DriverStatus`, `VehicleStatus`, `TripStatus`, `TripDirection`, `UserType`, `OtpPurpose`) have no
labels yet — add `HasLabel` if you surface them in the panel. Never compare against raw strings in
new code; compare enum cases (`$student->application_status !== ApplicationStatus::Approved`).

**Filament 5 layout** — each resource is 4+ files, never one big class:

```
app/Filament/Resources/<Plural>/
  <Singular>Resource.php        model, icon, Arabic labels, navigationGroup/Sort, getPages()
  Schemas/<Singular>Form.php    static configure(Schema $schema): Schema
  Tables/<Plural>Table.php      static configure(Table $table): Table  — columns/filters/recordActions
  Pages/{Create,Edit,List}<Singular>.php
```

Row actions go inside one `ActionGroup::make([...])->label('الإجراءات')->button()` — the tables are
wide, individual buttons crowd them. Navigation groups in use: `إدارة التشغيل`,
`البيانات الأساسية`, `المالية`, `النظام`.

**API layer.** Controllers under `app/Http/Controllers/Api/V1/<Area>/`, thin; validation in
`app/Http/Requests/<Area>/` FormRequests (or inline `$request->validate()` for small driver
actions, which is the existing pattern there); output through `app/Http/Resources/`. Auth is
Sanctum bearer tokens (`auth:sanctum`), authorization via Spatie
`->middleware('permission:manage_students')` on the route.

**Web (student) UI** is session auth (`auth` middleware) + Blade in `resources/views/student-auth/`.
The design system is one `<style>` block in [layouts/app.blade.php](resources/views/layouts/app.blade.php)
— **zero build step**: no Tailwind, no `@vite` in these views, so the student site works without
`npm run build`. Tailwind/Vite are installed but only wired to `resources/css/app.css`, which nothing
uses yet. Rules for this UI:

- **Palette comes from the logo only** — `#16756A` teal (primary), `#A31F45` maroon (danger / rejected
  states only), white surfaces, and neutrals deliberately tinted toward the teal. No gold, no cream.
  All of it is CSS custom properties in `:root`; change a token, not a rule.
- **Never put negative `letter-spacing` on Arabic text** — it breaks connected letterforms. The old
  design had `-.06em` on headings.
- **No marketing hero on functional screens.** Auth pages are one centered card
  (`.wrap--narrow .auth`); the dashboard is a real dashboard (`.stepper` → `.tiles` → sectioned form).
- Reusable pieces: `partials/brand-mark.blade.php` (the logo SVG — don't re-paste it) and
  `partials/flash.blade.php` (validation errors + `session('status')`).
- Layout hooks: `@section('topbar-sub')` for the header subtitle, `@section('topbar-actions')` for the
  header button, `@push('head')` / `@push('scripts')` for per-page assets. Gate Leaflet behind
  `@if ($canSubmit)` — the summary screen has no map.
- Admin login uses its own [layouts/panel.blade.php](resources/views/layouts/panel.blade.php), not the
  student layout, so student redesigns can't touch it and it carries no brand identity.

Component classes available: `.card`/`.card__head`/`.card__body`, `.field`/`.label`/`.input`/`.select`/
`.textarea`/`.file`/`.hint`, `.btn` + `--primary|--ghost|--quiet|--block`, `.alert` +
`--error|--success|--info`, `.stepper`/`.step` + `--done|--current|--failed|--upcoming`, `.tiles`/`.tile`,
`.badge` + `--ok|--wait|--bad|--neutral`, `.section`/`.section__num`, `.dl`/`.dl__row`, `.driver`,
`.map`, `.submit-bar`, `.grid-2`/`.col-full`, `.otp-input`.

**Migrations** are additive, timestamped `2026_*`, and reference enums for defaults
(`->default(UserType::Student->value)`). Keep a working `down()`.

**Tests** are Pest feature tests in `tests/Feature/`, `RefreshDatabase` applied globally via
`tests/Pest.php`. Prefer a feature test hitting the real route over a unit test.

---

## 5. Gotchas that will bite you

1. **`.gitignore` is empty (0 bytes); `.env` and `vendor/` are already tracked** — 17,778 of the
   17,978 tracked files are `vendor/`, and `.env` (APP_KEY + DB password) is in the initial commit.
   Never run a bare `git add -A` / `git commit -a`; stage explicit paths. Cleaning this up (write a
   real `.gitignore`, `git rm -r --cached vendor .env`, rotate `APP_KEY`) is a separate task — ask
   before doing it, since it rewrites what the repo tracks.
2. **`app/Http/Middleware/EnsureStudentToken.php` is dead and broken.** It queries `users.api_token`,
   a column dropped by `2026_07_11_010001_drop_legacy_api_token_from_users_table`. The `student.token`
   alias is registered in `bootstrap/app.php` but no route uses it. Use `auth:sanctum`; delete the
   middleware if you touch that area.
3. **Never `use App\Enums\X` inside a migration for a value that could be deleted.** Deleting the
   `StudyPeriod` enum broke *every* test, because `RefreshDatabase` re-runs the old migration that
   imported it. Old migrations now use plain strings (`->default('morning')`). Do the same in new
   ones for any enum you might remove later. Also: after deleting/moving classes run
   `composer dump-autoload` — the optimized classmap keeps pointing at deleted files and every
   request dies with `Failed to open stream` until you do (`-o` takes minutes here, plain is seconds).
4. **OTP shortcut `00000` is API-only.** `StudentAuthController`/`DriverAuthController` accept it in
   `local`/`testing`. The **web** flow validates `size:6`, so `00000` fails there — use the debug OTP
   shown on the OTP page in local instead.

   **The OTP form must never be submitted twice.** `verifyOtp` marks the code used, calls
   `Auth::login()` (which migrates the session) and clears the auth keys. A second POST therefore
   arrives with no `student_auth_phone` — it used to redirect silently to the login page *after a
   successful login*, so students saw "login failed" while the DB showed `verified_at` set and
   `attempts = 0`. Three guards now exist, keep all of them: the submit lock in
   [otp.blade.php](resources/views/student-auth/otp.blade.php) (auto-submit fires once, button
   disables), the `Auth::check()` early return in `verifyOtp`/`showOtp`, and the 419 handler in
   [bootstrap/app.php](bootstrap/app.php). That handler needs `$exceptions->respond()`, **not**
   `render()` — Laravel converts `TokenMismatchException` to an `HttpException` before render
   callbacks run, so a `render(fn (TokenMismatchException ...))` callback never fires.
5. **Landmark images** live on the `public` disk under `student-landmarks/`. Filament's table column
   uses `url(Storage::disk('public')->url(...))` with `checkFileExistence(false)`; the edit form
   preview inlines a base64 data URI. Don't "fix" these to plain `asset()` — they were made this way
   to work on this Windows/Laragon setup.

   **If images 404 in the panel, check `public/storage` first.** It must be a Windows *junction* to
   `storage/app/public`. A plain empty directory there makes `php artisan storage:link` report
   `The [public\storage] link already exists.` and do nothing — the code is fine, every image just
   404s. Diagnose and fix:

   ```powershell
   (Get-Item public\storage -Force).LinkType     # must print: Junction
   Remove-Item public\storage -Force -Recurse    # only if it is a plain empty dir
   php artisan storage:link
   ```
6. **Driver selection has exactly one implementation** — [DriverAssigner](app/Services/DriverAssigner.php):
   `eligibleFor()` (same university + active + has vehicle), `pickFor()` (least loaded with free
   capacity), `optionsFor()` (panel dropdown). Capacity itself is `Driver::hasCapacityFor()`.
   The Filament actions, the auto-approve intake, and `StudentAssignmentController` all go through
   these. Don't hand-roll `count() >= capacity` or re-query eligible drivers — that duplication was
   the original bug.
7. **Filament assets are committed** under `public/css`, `public/js`, `public/fonts` (untracked in
   git but present on disk). Re-run `filament:assets` only if the panel breaks.
8. **`make:session-table` refuses to run here.** `SessionTableCommand::migrationExists()` treats the
   presence of `0001_01_01_000000_create_users_table.php` as proof the sessions table is already
   covered — true in stock Laravel, false here because that file was trimmed to `users` only. The
   missing table caused a 500 on *every* web request (`SESSION_DRIVER=database`); fixed by
   [2026_07_30_000001_create_sessions_table.php](database/migrations/2026_07_30_000001_create_sessions_table.php).
   The same trimmed file also means there is no `password_reset_tokens` table — fine today (students
   use OTP, admin has no reset flow), but a password-reset feature would need it.
9. Driver route param binding uses closures in [routes/api.php](routes/api.php) so one controller
   method (`DriverTripController::mark`) serves six status endpoints. Add new statuses to the
   `$allowed` map there, not new controllers.

---

## 6. Docs to keep in sync

Changing the API means updating the handoff docs — mobile devs read these, not the code:

- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) — full API (student + driver + admin).
- [DRIVER_APP_API.md](DRIVER_APP_API.md) — driver-only subset.
- [driver_app_postman_collection.json](driver_app_postman_collection.json) — Postman collection.
- [MVP_TRACKING.md](MVP_TRACKING.md) — Done / Partially done / Not done ledger. Append to "Done"
  when you finish a feature.

Known open items (from MVP_TRACKING): thin test coverage for payments / OTP throttling / rejection
rules, no dedicated Filament reports page, `.env` is MySQL while the original spec said PostgreSQL.

---

## 7. The other working directory

`C:\Users\user\Desktop\01_Flutter_Projects\ksa1app` is a **separate, unrelated Flutter app**
(`masarlogistics-path.com`, endpoints `/auth/login`, `/drivers/nearby`, `/locations/cities`). It is
*not* a client of this API — this project's endpoints are `/api/v1/student/*` and `/api/v1/driver/*`.
Do not assume changes here affect it, and do not edit it unless asked explicitly.
