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
- Web OTP flow shows the debug OTP on the verification page in local development.
- Student web registration creates a safe placeholder email automatically for phone-only signup.
- Filament panel access is restricted to admin/accountant roles or admin user type.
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
