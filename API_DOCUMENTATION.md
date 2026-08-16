# Student Transport API Documentation

---

## ⚠️ BREAKING CHANGES — 2026-08-01

The morning/evening period system was removed and payment gained a third state.

| What | Before | Now |
| --- | --- | --- |
| `GET /transport-periods` | endpoint existed | **removed (404)** |
| `transport_period_id` in the application body | accepted | **removed** |
| `study_period` in the application body | required | **removed** |
| `study_period` / `transport_period` in responses | present | **removed** |
| University service | fixed trip periods | `university_service_types` on the student |
| `period` param on driver trip endpoints | required / optional | **removed** |
| `period` in trip-status objects | present | **removed** |
| `payment_status` | `paid` \| `unpaid` | `paid` \| `unpaid` \| **`deferred`** |
| Drivers | not tied to a university | each driver serves **one** university |

**`deferred` (دفع آجل)** means the student rides while the amount is still owed. The driver
endpoints treat `deferred` exactly like `paid`; only `unpaid` students are withheld.

The student now picks `transport_schedule_id` when the university has configured timed schedules.
The backend derives `service_type` from that schedule. Legacy universities without schedules may still send
`service_type` directly.

---

Last updated: 2026-08-08

Base URL examples:

- Local: `http://127.0.0.1:9000/api/v1`
- If the server runs on another port, replace `9000`.

All protected endpoints use Laravel Sanctum bearer tokens:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

## Main Values

### `payment_status`

- `paid`: مدفوع — يركب
- `deferred`: دفع آجل — يركب والمبلغ مستحق
- `unpaid`: غير مدفوع — لا يظهر للسائق

### `service_type`

- `outbound`: ذهاب فقط
- `return`: عودة فقط
- `round_trip`: ذهاب وعودة

### `direction`

- `outbound`: رحلة الذهاب، من البيت إلى الجامعة
- `return`: رحلة العودة، من الجامعة إلى البيت

### Student application status

- `draft`
- `pending`
- `approved`
- `rejected`
- `suspended`

### Payment status

- `unpaid`
- `paid`

### Trip status

- `pending`
- `picked_up`
- `arrived_at_university`
- `picked_up_from_university`
- `dropped_off_home`
- `absent`
- `not_found`

## Reference Data

These endpoints are public.

### Get universities

```http
GET /universities
```

Response:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Default University",
      "available_service_types": ["outbound", "return", "round_trip"],
      "transport_schedules": [
        {
          "id": 12,
          "service_type": "round_trip",
          "label": "الفترة الصباحية",
          "outbound_time": "07:00",
          "return_time": "14:00",
          "display_name": "الفترة الصباحية — ذهاب 7:00 ص - عودة 2:00 م"
        }
      ],
      "branches": []
    }
  ]
}
```

### Get university branches

```http
GET /branches
```

Response includes branch location when saved:

```json
{
  "data": [
    {
      "id": 1,
      "university_id": 1,
      "name": "Main Branch",
      "address": "Campus",
      "latitude": "15.5007000",
      "longitude": "32.5599000",
      "is_active": true
    }
  ]
}
```

Branch `latitude` and `longitude` are required when creating new branches because the driver return
route starts at the university branch. Admins can search OpenStreetMap from the branch form to fill them.

### Get areas

```http
GET /areas
```


## Student Auth

### Request OTP

```http
POST /student/auth/request-otp
```

Body:

```json
{
  "phone": "01012345678"
}
```

Response:

```json
{
  "message": "OTP sent successfully."
}
```

Limits:

- Max 3 OTP requests per 5 minutes.

### Verify OTP

```http
POST /student/auth/verify-otp
```

Body:

```json
{
  "phone": "01012345678",
  "otp": "123456",
  "name": "Student Name"
}
```

Development shortcut:

- In `local` and `testing`, OTP `00000` is accepted for testing.

Response:

```json
{
  "message": "Phone verified successfully.",
  "token": "1|token...",
  "user": {
    "id": 1,
    "name": "Student Name",
    "phone": "01012345678",
    "user_type": "student"
  }
}
```

### Logout

Protected.

```http
POST /student/auth/logout
```

## Student Application

All endpoints here are protected with the student token.

### Get current student application

```http
GET /student/me
```

Response:

```json
{
  "student": null
}
```

If application exists:

```json
{
  "student": {
    "id": 1,
    "name": "Student Name",
    "phone": "01012345678",
    "university": "Default University",
    "branch": "Main Branch",
    "area": "Area A",
    "service_type": "round_trip",
    "address": "Home address",
    "latitude": "15.5007000",
    "longitude": "32.5599000",
    "landmark_image_path": "student-landmarks/file.png",
    "application_status": "pending",
    "payment_status": "unpaid"
  }
}
```

To display landmark image:

```txt
http://127.0.0.1:9000/storage/{landmark_image_path}
```

Example:

```txt
http://127.0.0.1:9000/storage/student-landmarks/file.png
```

### Create application

```http
POST /student/application
```

Body:

```json
{
  "university_id": 1,
  "university_branch_id": 1,
  "area_id": 1,
  "transport_schedule_id": 12,
  "address": "Home near landmark",
  "latitude": 15.5007,
  "longitude": 32.5599,
  "landmark_image_path": "student-landmarks/file.png",
  "notes": "Optional notes"
}
```

Notes:

- `transport_schedule_id` is required when the selected university has active schedules.
- The schedule must be active and belong to `university_id`; `service_type` is derived by the backend.
- For a legacy university with no schedules, send `service_type` instead.
- `landmark_image_path` in this API expects an already uploaded path. The current web form uploads the image through Blade, not through a mobile upload API yet.

Response:

```json
{
  "message": "Student application created successfully.",
  "student": {}
}
```

### Submit draft application

```http
POST /student/application/submit
```

Only `draft` applications can be submitted.

## Driver Auth

Drivers are created by the admin from Filament with:

- name
- phone
- password

Current mobile driver auth uses OTP endpoints, same style as student auth.

### Request driver OTP

```http
POST /driver/auth/request-otp
```

Body:

```json
{
  "phone": "01000000001"
}
```

If driver account does not exist:

```json
{
  "message": "Driver account not found."
}
```

### Verify driver OTP

```http
POST /driver/auth/verify-otp
```

Body:

```json
{
  "phone": "01000000001",
  "otp": "00000"
}
```

Development shortcut:

- In `local` and `testing`, OTP `00000` is accepted for testing.

Response:

```json
{
  "message": "Phone verified successfully.",
  "token": "1|token...",
  "user": {
    "id": 2,
    "name": "Driver One",
    "phone": "01000000001",
    "user_type": "driver"
  }
}
```

### Driver logout

Protected.

```http
POST /driver/auth/logout
```

## Driver Dashboard

All endpoints here are protected with the driver token.

The backend only returns students who are:

- assigned to the authenticated driver
- `application_status = approved`
- `payment_status = paid`
- driver is active

### Driver profile

```http
GET /driver/me
```

### Driver vehicle

```http
GET /driver/vehicle
```

Response:

```json
{
  "data": {
    "id": 1,
    "plate_number": "BUS123",
    "vehicle_type": "van",
    "color": "white",
    "capacity": 13,
    "status": "active"
  }
}
```

### All assigned students

```http
GET /driver/students
```

This is a general list and is not distance-sorted.

### Trip list ordered by nearest pickup point

This is the main endpoint for the driver mobile app.

```http
GET /driver/trips?driver_latitude=15.5007&driver_longitude=32.5599&direction=outbound&transport_schedule_id=12
```

Query params:

- `driver_latitude`: required numeric, current driver latitude from GPS
- `driver_longitude`: required numeric, current driver longitude from GPS
- `direction`: required, `outbound` or `return`

Logic:

- `outbound`: sorted by distance from driver to student home.
- `return`: sorted by distance from driver to university branch.
- `service_type = outbound` appears only in outbound.
- `service_type = return` appears only in return.
- `service_type = round_trip` appears in both.
- `transport_schedule_id` is optional. Send it to return only the students assigned to that exact timed trip.

Response:

```json
{
  "summary": {
    "direction": "outbound",
    "students_count": 2
  },
  "data": [
    {
      "id": 10,
      "name": "Student One",
      "phone": "01012345678",
      "university": "Default University",
      "branch": "Main Branch",
      "area": "Area A",
      "service_type": "round_trip",
      "address": "Home address",
      "latitude": "15.5007000",
      "longitude": "32.5599000",
      "landmark_image_path": "student-landmarks/file.png",
      "application_status": "approved",
      "payment_status": "paid",
      "distance_km": 1.24,
      "route": {
        "direction": "outbound",
        "from": {
          "type": "home",
          "label": "Home address",
          "latitude": "15.5007000",
          "longitude": "32.5599000"
        },
        "to": {
          "type": "university",
          "label": "Default University - Main Branch",
          "latitude": "15.5500000",
          "longitude": "32.6000000"
        }
      },
      "current_trip_status": null
    }
  ]
}
```

For return trip:

```http
GET /driver/trips?driver_latitude=15.55&driver_longitude=32.60&direction=return
```

In return response:

- `route.from.type = university`
- `route.to.type = home`

### Legacy nearest endpoint

```http
GET /driver/students/nearest?driver_latitude=15.5007&driver_longitude=32.5599&direction=outbound
```

This returns the same sorted structure as `/driver/trips`, but `direction` is optional.

Use `/driver/trips` for new app work.

## Driver Trip Status Updates

All endpoints are protected with driver token.

Optional body for all status updates:

```json
{
  "direction": "outbound",
  "notes": "Optional notes"
}
```

If `direction` is not sent:

- `picked-up` defaults to `outbound`
- `arrived-at-university` defaults to `outbound`
- `picked-up-from-university` defaults to `return`
- `dropped-off-home` defaults to `return`
- `absent` defaults to `outbound` unless the app sends `direction=return`
- `not-found` defaults to `outbound` unless the app sends `direction=return`

Recommended: the app should always send `direction`.

### Mark picked up from home

```http
POST /driver/students/{student_id}/picked-up
```

Stored status:

```txt
picked_up
```

### Mark arrived at university

```http
POST /driver/students/{student_id}/arrived-at-university
```

Stored status:

```txt
arrived_at_university
```

### Mark picked up from university

```http
POST /driver/students/{student_id}/picked-up-from-university
```

Stored status:

```txt
picked_up_from_university
```

### Mark dropped off home

```http
POST /driver/students/{student_id}/dropped-off-home
```

Stored status:

```txt
dropped_off_home
```

### Mark absent

```http
POST /driver/students/{student_id}/absent
```

### Mark not found

```http
POST /driver/students/{student_id}/not-found
```

Successful response:

```json
{
  "message": "Trip status updated."
}
```

Forbidden response when the student does not belong to the driver:

```json
{
  "message": "This student is not available for the current driver."
}
```

## Admin/Management API

These endpoints are protected by Sanctum and permissions. Filament is the primary admin UI, so the mobile app usually does not need them.

### Admin students

```http
GET /admin/students
POST /admin/students/{student_id}/approve
POST /admin/students/{student_id}/reject
POST /admin/students/{student_id}/suspend
POST /admin/students/{student_id}/mark-paid
POST /admin/students/{student_id}/change-driver
```

### Payments

```http
GET /payments
POST /payments
```

Create payment body:

```json
{
  "student_id": 1,
  "amount": 5000,
  "payment_date": "2026-07-13",
  "payment_method": "cash",
  "reference_number": "REF-001",
  "notes": "Optional"
}
```

### Trip status reports

```http
GET /trip-statuses
POST /trip-statuses
```

Create/update trip status body:

```json
{
  "student_id": 1,
  "trip_date": "2026-07-13",
  "direction": "outbound",
  "status": "picked_up",
  "notes": "Optional"
}
```

### Reports summary

```http
GET /admin/reports/summary
```

Optional filters depend on backend validation:

- `date_from`
- `date_to`
- `driver_id`

## Recommended Mobile App Flow

### Student app

1. `GET /universities`
2. `GET /areas`
4. Request/verify OTP.
5. Save token.
6. `GET /student/me`
7. If no application, submit application.
8. Display status until admin approves.

### Driver app

1. Request/verify OTP.
2. Save token.
3. Get driver profile: `GET /driver/me`
4. Get vehicle: `GET /driver/vehicle`
5. Get phone GPS location.
6. Call `/driver/trips` with:
   - current latitude
   - current longitude
   - period
   - direction
7. Show students ordered by `distance_km`.
8. For each student, use `route.from` and `route.to`.
9. Update trip status with the correct endpoint and send `direction`.

## Notes For App Developer

- Always send `Accept: application/json`.
- Use `Authorization: Bearer <token>` after login.
- `landmark_image_path` is a storage path, not a full URL. Prefix with `/storage/`.
- For local testing, image URL example:
  `http://127.0.0.1:9000/storage/student-landmarks/file.png`
- The `/driver/trips` endpoint is the correct endpoint for ordered route work.
- The driver app should send GPS location every time it loads or refreshes the trip list.
- If `direction=return`, sort is based on university branch pickup point.
- If `direction=outbound`, sort is based on student home pickup point.
# Driver operational trips

Use `GET /driver/trips/available` to display today's grouped trip cards. Start a card using `POST /driver/trips/start` with the returned `transport_schedule_ids`, `university_branch_id`, and `direction`. The response returns `trip_id`; send it when loading `/driver/trips` and with every driver student-status action. Cards are grouped by university branch, direction, and time, so different service types sharing the same actual trip are shown together.
