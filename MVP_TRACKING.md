# Student Transport MVP Tracking

Last updated: 2026-07-11

## Overall Status

The project has the main MVP backend structure in place: migrations, models, enums, OTP sender abstraction, Sanctum token auth, student flow, driver flow, admin APIs, Filament resources, Spatie roles, payments, trip statuses, and basic tests.

The remaining gaps are mostly environment alignment and deeper polish: PostgreSQL/PHP/Filament version alignment, richer report screens, and more exhaustive test coverage.

## Done

- Laravel project exists at `C:\Users\ahmedpro\Desktop\laravel\bus`.
- Core tables created: `users`, `students`, `universities`, `university_branches`, `areas`, `drivers`, `vehicles`, `student_trip_statuses`, `payments`, `otp_codes`.
- Models created with main relationships.
- Enums created for user type, application status, payment status, study period, service type, driver status, vehicle status, trip direction, trip status, and OTP purpose.
- OTP abstraction exists: `OtpSender` and `LogOtpSender`.
- Student auth API exists: request OTP, verify OTP, logout.
- Student application API exists.
- Student application submit action exists and changes `draft` to `pending`.
- Reference data API exists for universities, branches, and areas.
- Driver and vehicle management APIs exist.
- Driver assignment exists with backend capacity check.
- Payment API exists and updates student payment status to `paid`.
- Trip status API exists.
- Admin student actions exist: approve, reject, suspend, mark paid, change driver.
- Driver API exists under `/api/v1/driver`.
- Haversine nearest sorting exists for driver students.
- Driver API filters visible students to approved, paid, assigned students for active drivers.
- Driver trip status updates check that the authenticated driver owns the student.
- Laravel Sanctum is installed and API routes use `auth:sanctum`.
- Spatie Laravel Permission installed.
- Roles seeded: `super_admin`, `admin`, `accountant`.
- Permissions seeded: `manage_students`, `approve_students`, `reject_students`, `manage_drivers`, `manage_vehicles`, `manage_universities`, `manage_areas`, `manage_payments`, `view_reports`.
- Filament installed and admin panel provider exists.
- Filament resources generated: Students, Drivers, Vehicles, Universities, UniversityBranches, Areas, Payments, Users.
- StudentsResource has actions: approve, reject, mark paid, assign driver, change driver, suspend.
- StudentsResource has the requested filters: application status, payment status, university, branch, area, driver, study period, and service type.
- Basic Filament dashboard stats widget exists.
- Student web auth UI exists with shared `layouts/app.blade.php`, designed login, OTP, and student home pages.
- Student dashboard now includes the application form after OTP: university, branch, study period, service type, area, address, live map location, landmark image upload, notes, and submit-to-pending flow.
- Student-facing Blade layout is now mobile responsive with safe viewport settings, sticky compact header, single-column mobile forms, larger tap targets, mobile-friendly map height, and corrected Arabic text.
- Student web application saving is covered by feature tests, including saving student data and rejecting a branch that does not belong to the selected university.
- Students with an existing saved application now see the saved application summary after login and cannot create or overwrite another application by submitting the form again.
- Student landmark images are stored on the public disk and `public/storage` is linked.
- Admin web login UI exists at `/admin/login` with a normal Laravel form that redirects into Filament after successful login.
- Filament public assets have been published to `public/css/filament`, `public/js/filament`, and `public/fonts/filament`.
- Web OTP flow shows the debug OTP on the verification page in local development.
- Student web auth now distinguishes existing accounts from new registrations by phone number, and existing students keep their saved application data after login.
- Student login and registration are now separate flows: login rejects unregistered phone numbers, and registration rejects already registered phone numbers.
- Web auth distinction is covered by feature tests for existing-account login and new-account registration.
- Student web registration creates a safe placeholder email automatically for phone-only signup.
- Filament panel access is restricted to admin/accountant roles or admin user type.
- Filament Students section is localized in Arabic: columns, filters, form labels, actions, status options, payment options, study periods, and service types.
- Filament Students table now uses a direct public storage URL for landmark images and groups row actions under one Arabic `الإجراءات` button to avoid crowded rows.
- Filament Payments form now selects students by `student name - phone number`, supports search by name/phone, and shows the receiver name instead of raw numeric IDs.
- Filament Drivers create/edit now manages a real driver user with name, phone number, and password for future app login.
- Filament student approval now collects driver assignment and payment details in one approval modal, then approves the application, assigns the driver, marks payment as paid, and creates a payment record together.
- Driver API now exposes `/api/v1/driver/trips` to list assigned approved/paid students by period and direction, ordered by nearest pickup point from the driver's current location, with route details and distance.
- Driver trip status updates now store the correct trip direction for outbound and return actions instead of always using outbound.
- Transport periods are now dynamic: admins can manage names, morning/evening type, outbound time, return time, active state, and sort order from Filament.
- Student registration now displays active transport periods from the database instead of fixed morning/evening options, while keeping the old `study_period` value synced for backward compatibility.
- Public API exposes `/api/v1/transport-periods` for mobile apps to load the same active period list.
- API handoff documentation added in `API_DOCUMENTATION.md`, covering auth, reference data, student application, driver trips, trip statuses, and recommended mobile flow.
- Driver-only mobile handoff documentation added in `DRIVER_APP_API.md`, focused only on driver auth, vehicle, ordered trips, and trip status updates.
- Local/testing OTP shortcut added: code `00000` verifies student and driver OTP flows without SMS provider, and Postman driver collection uses it by default.
- API Resources exist for students, vehicles, payments, and trip statuses.
- Spatie permission middleware is registered and management/admin API routes are protected by permissions.
- Basic feature tests exist for OTP, student application, and driver assignment.
- Test suite currently passes.

## Partially Done

- OTP rate limiting and attempt tracking:
  Request throttling and max attempts are implemented, but this can still be hardened with custom tests and clearer expiry cleanup.
- Filament reports:
  Basic widget exists and the API summary supports date and driver filters. A richer Filament report page is still optional.
- Tests:
  Important tests exist and pass, but coverage is not complete for payments, driver API, rejection rules, report counts, and OTP throttling.

## Not Done / Mismatch

- PostgreSQL:
  The prompt says PostgreSQL, but `.env` currently points to MySQL.
- PHP version:
  The prompt says PHP 8.4. The local CLI reported PHP 8.3 earlier.
- Filament version:
  The prompt says Filament 4, but the project has Filament 5 installed.

## Recommended Next Steps

1. Add tests for payments, driver endpoints, OTP attempts, rejection reason, and capacity failures.
2. Add a dedicated Filament reports page if the dashboard widget is not enough.
3. Decide whether to keep MySQL/Filament 5/PHP 8.3 or align exactly with PostgreSQL/Filament 4/PHP 8.4.
