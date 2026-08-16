# CODEMAP — where everything lives

Companion to [../CLAUDE.md](../CLAUDE.md). Use §1 to locate a feature, §2 as copy-paste recipes for
the common change types, §3 for the API surface, §4 for schema.

---

## 1. Entity → files (one row = everything that touches that concept)

| Concept | Table | Model | Filament | API controller | Web |
| --- | --- | --- | --- | --- | --- |
| Student / application | `students` | [Student.php](../app/Models/Student.php) | [Resources/Students/](../app/Filament/Resources/Students/) | [StudentController.php](../app/Http/Controllers/Api/V1/StudentController.php), [Admin/StudentAdminController.php](../app/Http/Controllers/Api/V1/Admin/StudentAdminController.php) | [StudentApplicationWebController.php](../app/Http/Controllers/StudentApplicationWebController.php), [StudentHomeController.php](../app/Http/Controllers/StudentHomeController.php) |
| Driver | `drivers` | [Driver.php](../app/Models/Driver.php) | [Resources/Drivers/](../app/Filament/Resources/Drivers/) | [Management/DriverController.php](../app/Http/Controllers/Api/V1/Management/DriverController.php), [Driver/DriverDashboardController.php](../app/Http/Controllers/Api/V1/Driver/DriverDashboardController.php) | — |
| Vehicle | `vehicles` | [Vehicle.php](../app/Models/Vehicle.php) | [Resources/Vehicles/](../app/Filament/Resources/Vehicles/) | [Management/VehicleController.php](../app/Http/Controllers/Api/V1/Management/VehicleController.php) | — |
| Trip status | `student_trip_statuses` | [StudentTripStatus.php](../app/Models/StudentTripStatus.php) | — (widget count only) | [Driver/DriverTripController.php](../app/Http/Controllers/Api/V1/Driver/DriverTripController.php), [Trips/TripStatusController.php](../app/Http/Controllers/Api/V1/Trips/TripStatusController.php) | — |
| Payment | `payments` | [Payment.php](../app/Models/Payment.php) | [Resources/Payments/](../app/Filament/Resources/Payments/) | [Finance/PaymentController.php](../app/Http/Controllers/Api/V1/Finance/PaymentController.php) | — |
| University | `universities` | [University.php](../app/Models/University.php) | [Resources/Universities/](../app/Filament/Resources/Universities/) | [ReferenceData/UniversityController.php](../app/Http/Controllers/Api/V1/ReferenceData/UniversityController.php) | — |
| Branch | `university_branches` | [UniversityBranch.php](../app/Models/UniversityBranch.php) | [Resources/UniversityBranches/](../app/Filament/Resources/UniversityBranches/) | [ReferenceData/UniversityBranchController.php](../app/Http/Controllers/Api/V1/ReferenceData/UniversityBranchController.php) | — |
| Area | `areas` | [Area.php](../app/Models/Area.php) | [Resources/Areas/](../app/Filament/Resources/Areas/) | [ReferenceData/AreaController.php](../app/Http/Controllers/Api/V1/ReferenceData/AreaController.php) | — |
| User / roles | `users`, `roles`, `permissions` | [User.php](../app/Models/User.php) | [Resources/Users/](../app/Filament/Resources/Users/) | — | [AdminAuthController.php](../app/Http/Controllers/AdminAuthController.php) |
| OTP | `otp_codes` | [OtpCode.php](../app/Models/OtpCode.php) | — | [StudentAuthController.php](../app/Http/Controllers/Api/V1/StudentAuthController.php), [Driver/DriverAuthController.php](../app/Http/Controllers/Api/V1/Driver/DriverAuthController.php) | [StudentWebAuthController.php](../app/Http/Controllers/StudentWebAuthController.php) |
| Reports | — | — | [Widgets/DashboardStatsWidget.php](../app/Filament/Widgets/DashboardStatsWidget.php) | [Admin/ReportController.php](../app/Http/Controllers/Api/V1/Admin/ReportController.php) | — |

Cross-cutting: [routes/api.php](../routes/api.php) · [routes/web.php](../routes/web.php) ·
[bootstrap/app.php](../bootstrap/app.php) (middleware aliases, JSON exceptions for `api/*`) ·
[AdminPanelProvider.php](../app/Providers/Filament/AdminPanelProvider.php) (panel, brand, Amber
primary, discovery) · [AppServiceProvider.php](../app/Providers/AppServiceProvider.php) (binds
`OtpSender` → `LogOtpSender`) · [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php) (roles,
permissions, admin, default university with its transport times).

**Approval / assignment rules** (changed 2026-08-01):

| Concern | Where |
| --- | --- |
| University automatic intake + registration window applied on submit | [Services/ApplicationIntake.php](../app/Services/ApplicationIntake.php) |
| Bulk enable/disable for every current university | [Filament/Pages/Dashboard.php](../app/Filament/Pages/Dashboard.php), [UniversityIntakeControl.php](../app/Services/UniversityIntakeControl.php) |
| Eligible drivers + pick-least-loaded + dropdown labels | [Services/DriverAssigner.php](../app/Services/DriverAssigner.php) |
| Capacity check | `Driver::hasCapacityFor()` in [Driver.php](../app/Models/Driver.php) |
| Manual per-row buttons (override) | [Tables/StudentsTable.php](../app/Filament/Resources/Students/Tables/StudentsTable.php) |
| The two switches in the UI | [Schemas/UniversityForm.php](../app/Filament/Resources/Universities/Schemas/UniversityForm.php) |

`auto_approve` → status `approved` + least-loaded eligible driver; if none has capacity the student
stays **approved with no driver** (filter «مقبول بدون سائق» in the students table).
With no dates, the combined option is always open. With start/end dates, it only applies inside the
window. The dashboard bulk action overwrites every current university: enable means unconditional
approval + deferred payment, while disable turns both off.

Blade:

| File | Role |
| --- | --- |
| [layouts/app.blade.php](../resources/views/layouts/app.blade.php) | student shell + the **whole** design system (`:root` tokens + components), zero build step |
| [layouts/panel.blade.php](../resources/views/layouts/panel.blade.php) | standalone shell for the admin login only — own CSS, no brand identity, `noindex` |
| [partials/brand-mark.blade.php](../resources/views/partials/brand-mark.blade.php) | the logo SVG — `@include(..., ['size' => 38])` |
| [partials/flash.blade.php](../resources/views/partials/flash.blade.php) | validation errors + `session('status')` |
| `student-auth/login,register,otp` | centered single-card auth screens |
| [student-auth/home.blade.php](../resources/views/student-auth/home.blade.php) | dashboard: stepper → tiles → summary **or** 4-section form + Leaflet |
| [admin-auth/login.blade.php](../resources/views/admin-auth/login.blade.php) | admin login (extends `layouts.panel`) |

Panel path: [config/panel.php](../config/panel.php) → `ADMIN_PANEL_PATH` (`rs-panel`), consumed by
[AdminPanelProvider](../app/Providers/Filament/AdminPanelProvider.php), [routes/web.php](../routes/web.php),
and [AdminAuthController](../app/Http/Controllers/AdminAuthController.php).

---

## 2. Recipes

### Add a field to the student application
1. New migration: `php artisan make:migration add_x_to_students_table`.
2. `$fillable` (+ `$casts` if enum/date) in [Student.php](../app/Models/Student.php).
3. Validation + Arabic message in [StudentApplicationWebController::store](../app/Http/Controllers/StudentApplicationWebController.php) **and** [StoreStudentRequest.php](../app/Http/Requests/Students/StoreStudentRequest.php) (API).
4. Form input in `student-auth/home.blade.php` (web) and [Schemas/StudentForm.php](../app/Filament/Resources/Students/Schemas/StudentForm.php) (admin) — Arabic `->label()`.
5. Column in [Tables/StudentsTable.php](../app/Filament/Resources/Students/Tables/StudentsTable.php), filter too if it's categorical.
6. Expose in [StudentResource.php](../app/Http/Resources/StudentResource.php) if mobile needs it → then update [API_DOCUMENTATION.md](../API_DOCUMENTATION.md).
7. Feature test in `tests/Feature/StudentWebApplicationTest.php` / `tests/Feature/Api/`.

### Add a Filament resource
`php artisan make:filament-resource X --generate`, then Arabic-ize: `$modelLabel`,
`$pluralModelLabel`, `$navigationLabel`, `$navigationGroup`, `$navigationSort`, every `->label()`,
and wrap row actions in `ActionGroup::make([...])->label('الإجراءات')->button()`. Copy
[Resources/Areas/](../app/Filament/Resources/Areas/) as the smallest template;
[Resources/Students/](../app/Filament/Resources/Students/) for one with custom actions.

### Add a Filament row action with a modal form
Pattern lives in `StudentsTable` (`approve`): `Action::make('name')->label(...)->form([...])
->action(fn (Student $record, array $data) => ...)`, wrap multi-table writes in `DB::transaction`,
report with `Notification::make()->title('...')->success()->send()`, add
`->modalHeading()/->modalDescription()/->modalSubmitActionLabel()` in Arabic. Guard visibility with
`->visible(fn (Student $record) => ...)`.

### Add an API endpoint
1. Route in [routes/api.php](../routes/api.php) inside the right `prefix` group; attach
   `auth:sanctum` and `permission:<name>` (permissions list in §5).
2. Controller under `Api/V1/<Area>/`; FormRequest in `app/Http/Requests/<Area>/`.
3. Return `response()->json(['data' => XResource::collection(...)])` — existing shape.
4. Test in `tests/Feature/Api/`.
5. Update [API_DOCUMENTATION.md](../API_DOCUMENTATION.md) (+ [DRIVER_APP_API.md](../DRIVER_APP_API.md)
   and the Postman collection if it's a driver endpoint).

### Add a trip status
Add the case to [TripStatus.php](../app/Enums/TripStatus.php), the slug→enum entry in
`DriverTripController::$allowed`, a route line in the driver group in `routes/api.php`, and the
direction mapping in `DriverTripController::directionForStatus` if it belongs to the return leg.

### Add a permission
Append to the `$permissions` array in [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php),
add it to the right role's `syncPermissions`, reseed, then use
`->middleware('permission:<name>')` on routes.

### Add a student-facing screen
Extend `layouts.app`, use the existing component classes (list in [../CLAUDE.md](../CLAUDE.md) §4) —
don't write new CSS in the view. New shared styles go in the `<style>` block of
[layouts/app.blade.php](../resources/views/layouts/app.blade.php) as a token or component class. Use
`@include('partials.flash')` for errors, `@include('partials.brand-mark', ['size' => 38])` for the
logo, `@section('topbar-actions')` for a header button. Auth-style screen → wrap in
`<div class="wrap wrap--narrow auth">`; app screen → `<div class="wrap stack-16">`.

### Move the admin panel to a different path
Set `ADMIN_PANEL_PATH` in `.env` (or the default in [config/panel.php](../config/panel.php)), then
`php artisan optimize:clear`. Nothing else to touch — the provider, routes, and controller all read
that one value. Verify afterwards: old path 404s, new `/{path}/login` renders the custom form, and
no student view mentions the path.

### Change the OTP sender to a real SMS provider
Implement [OtpSender](../app/Contracts/OtpSender.php) (e.g. `App\Services\SmsOtpSender`) and rebind
in [AppServiceProvider::register](../app/Providers/AppServiceProvider.php). Nothing else changes —
all four auth controllers resolve the interface.

---

## 3. API surface (all under `/api/v1`)

**Public:** `GET /universities` · `GET /branches` · `GET /areas`

**Student:** `POST /student/auth/request-otp` · `POST /student/auth/verify-otp` → token
· *(sanctum)* `POST /student/auth/logout` · `GET /student/me` · `POST /student/application`
· `POST /student/application/submit` (draft → pending)

**Driver:** `POST /driver/auth/request-otp` · `POST /driver/auth/verify-otp`
· *(sanctum)* `POST /driver/auth/logout` · `GET /driver/me` · `GET /driver/vehicle`
· `GET /driver/students` · `GET /driver/students/nearest` · `GET /driver/trips`
· `POST /driver/students/{student}/{picked-up | arrived-at-university |
picked-up-from-university | dropped-off-home | absent | not-found}`

**Management** *(sanctum + permission)*: `POST /universities` `POST /branches` `POST /areas`
· `GET|POST /drivers` · `GET|POST /vehicles` · `POST /students/{student}/assign-driver`
· `GET|POST /payments` · `GET|POST /trip-statuses`

**Admin:** `GET /admin/students` · `POST /admin/students/{student}/{approve | reject | suspend |
mark-paid | change-driver}` · `GET /admin/reports/summary`

Driver visibility rule (enforced in `DriverDashboardController` + `DriverTripController`): student
must be `driver_id = me` **and** `application_status = approved` **and** `payment_status` in
`PaymentStatus::ridingValues()` (`paid` or `deferred`), and the driver must be `active`. Outbound
serves `outbound|round_trip`, return serves `return|round_trip`; pickup point for return is the
branch coordinate, otherwise the home pin. There is **no `period` parameter** — it was removed with
the morning/evening system.

---

## 4. Schema quick reference

```
users              id, name, email, phone*, password, phone_verified_at, user_type, timestamps
students           user_id→users, university_id, university_branch_id, area_id, driver_id?,
                   service_type, address, latitude, longitude, landmark_image_path, notes?,
                   application_status, rejection_reason?, payment_status(paid|unpaid|deferred)
drivers            user_id→users, university_id?, status
vehicles           driver_id→drivers (unique), plate_number, vehicle_type, color, capacity=13, status
universities       name, available_service_types[], auto_approve, automatic_intake_starts_at?,
                   automatic_intake_ends_at?, is_active
university_branches university_id, name, address, latitude?, longitude?, is_active
areas              name, is_active
student_trip_statuses student_id, driver_id, trip_date, direction, status, notes?,
                   updated_by?   UNIQUE(student_id, trip_date, direction)
payments           student_id, amount, payment_date, payment_method?, reference_number?, notes?,
                   received_by→users
otp_codes          phone(idx), code(hashed), purpose, expires_at, attempts, verified_at?
```

Deletes: `university_id` / `university_branch_id` / `area_id` on students and `received_by` on
payments are `restrictOnDelete`; `driver_id` is `nullOnDelete`; user/driver cascades.

---

## 5. Roles & permissions (seeded)

`super_admin` = all · `admin` = everything except `manage_payments` · `accountant` =
`manage_payments`, `view_reports`.

Permissions: `manage_students`, `approve_students`, `reject_students`, `manage_drivers`,
`manage_vehicles`, `manage_universities`, `manage_areas`, `manage_payments`, `view_reports`.

Panel access ([User::canAccessPanel](../app/Models/User.php)): `user_type = admin` **or** one of
`super_admin|admin|accountant`.

---

## 6. Tests (18 passing, sqlite in-memory)

```
tests/Feature/Api/DriverAssignmentTest.php    capacity + assignment rules
tests/Feature/Api/DriverAuthTest.php          driver OTP
tests/Feature/Api/DriverTripsTest.php         ordered trips + status updates
tests/Feature/Api/StudentAuthTest.php         student OTP
tests/Feature/StudentWebApplicationTest.php   web application save, branch/university mismatch
tests/Feature/StudentWebAuthFlowTest.php      login vs register by phone
```

Only `database/factories/UserFactory.php` exists — other models are created with
`Model::create([...])` inline in tests. Follow that unless you add proper factories.
