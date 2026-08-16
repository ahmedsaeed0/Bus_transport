# Driver App API

Last updated: 2026-08-01

This document is only for the driver mobile app.

---

## ⚠️ BREAKING CHANGES — 2026-08-01

The morning/evening period system was removed. Update the app before deploying against this backend.

| What | Before | Now |
| --- | --- | --- |
| `period` query param on `/driver/trips` | **required** (`morning` \| `evening`) | **removed** — sending it is ignored |
| `period` query param on `/driver/students/nearest` | optional | **removed** |
| `period` field in trip-status objects | present | **removed** |
| `study_period` field on a student | present | **removed** |
| `transport_period` object on a student | present | **removed** |
| University service | came from `transport_period` | now `university_service_types` on the student |
| Timed university trips | not available | `transport_schedule` on each student; filter trips with `transport_schedule_id` |
| Which students the driver sees | `payment_status = paid` only | `paid` **or** `deferred` (دفع آجل) |

**Minimum change to keep working:** drop `&period=...` from the `/driver/trips` request, and stop reading
`student.study_period` / `student.transport_period`. Read `student.university_service_types` instead:

```json
"university_service_types": ["outbound", "return", "round_trip"]
```

A student may now have `"payment_status": "deferred"` — this student **rides normally**. Treat
`paid` and `deferred` identically; only `unpaid` students are withheld (they never reach the app).

---

Base URL:

```txt
http://127.0.0.1:9000/api/v1
```

In production, replace the domain/port.

After login, every protected request must include:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

## Important Values

### Payment status

```txt
paid       مدفوع     — rides
deferred   دفع آجل   — rides, amount still owed
unpaid     غير مدفوع — never sent to the driver app
```

### Trip direction

```txt
outbound
return
```

Meaning:

- `outbound`: from student home to university.
- `return`: from university to student home.

### Student service type

The driver does not need to choose this, but it affects which students appear:

- `outbound`: student appears only in outbound trips.
- `return`: student appears only in return trips.
- `round_trip`: student appears in both outbound and return trips.

### Trip status

Statuses saved by backend:

- `picked_up`
- `arrived_at_university`
- `picked_up_from_university`
- `dropped_off_home`
- `absent`
- `not_found`

## Auth

Current driver auth is OTP based.

Driver accounts are created by admin from the dashboard with:

- driver name
- phone
- password

The current API uses phone OTP. Password login can be added later if required.

Development shortcut:

- In `local` and `testing` environments, the OTP `00000` is accepted without sending SMS.
- This is only for testing until the real OTP provider is connected.
- Do not enable this shortcut in production.

### Request OTP

```http
POST /driver/auth/request-otp
```

Body:

```json
{
  "phone": "01000000001"
}
```

Success:

```json
{
  "message": "OTP sent successfully."
}
```

If phone is not a driver:

```json
{
  "message": "Driver account not found."
}
```

Possible errors:

- `404`: driver account not found
- `429`: too many OTP requests
- `422`: validation error

### Verify OTP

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

Success:

```json
{
  "message": "Phone verified successfully.",
  "token": "1|example-token",
  "user": {
    "id": 2,
    "name": "Driver One",
    "phone": "01000000001",
    "user_type": "driver"
  }
}
```

Save `token` securely in the app and use it as Bearer token.

### Logout

Protected.

```http
POST /driver/auth/logout
```

Success:

```json
{
  "message": "Logged out successfully."
}
```

## Driver Profile

Protected.

```http
GET /driver/me
```

Returns the authenticated driver user.

Example:

```json
{
  "data": {
    "id": 2,
    "name": "Driver One",
    "phone": "01000000001",
    "user_type": "driver"
  }
}
```

## Driver Vehicle

Protected.

```http
GET /driver/vehicle
```

Success:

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

If no vehicle is assigned:

```json
{
  "data": null
}
```

## Driver Trips

This is the main endpoint for the app.

It returns only students who are:

- assigned to the logged-in driver
- approved by admin
- `payment_status` is `paid` **or** `deferred` (unpaid students are excluded)
- driver is active
- matching the requested direction

It sorts students by nearest pickup point based on the driver current GPS location.

### Get trip students ordered by distance

Protected.

```http
GET /driver/trips?driver_latitude=15.5007&driver_longitude=32.5599&direction=outbound&transport_schedule_id=12
```

Query parameters:

| Name | Required | Values | Description |
|---|---:|---|---|
| `driver_latitude` | yes | numeric | Current driver GPS latitude |
| `driver_longitude` | yes | numeric | Current driver GPS longitude |
| `direction` | yes | `outbound`, `return` | Trip direction |

### Outbound trip

Use:

```txt
direction=outbound
```

Sorting:

- by distance from driver location to student home.

Route:

- `route.from` = home
- `route.to` = university

### Return trip

Use:

```txt
direction=return
```

Sorting:

- by distance from driver location to university branch.

Route:

- `route.from` = university
- `route.to` = home

### Response example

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
      "university_service_types": ["outbound", "return", "round_trip"],
      "branch": "Main Branch",
      "area": "Area A",
      "driver": {
        "id": 1,
        "name": "Driver One",
        "phone": "01000000001",
        "vehicle": {
          "plate_number": "BUS123",
          "vehicle_type": "van",
          "color": "white"
        }
      },
      "service_type": "round_trip",
      "transport_schedule": {
        "id": 12,
        "outbound_time": "07:00",
        "return_time": "14:00",
        "display_name": "ذهاب 7:00 ص - عودة 2:00 م"
      },
      "address": "Home address near landmark",
      "latitude": "15.5007000",
      "longitude": "32.5599000",
      "landmark_image_path": "student-landmarks/file.png",
      "notes": "Optional notes",
      "application_status": "approved",
      "payment_status": "paid",
      "distance_km": 1.24,
      "route": {
        "direction": "outbound",
        "from": {
          "type": "home",
          "label": "Home address near landmark",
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

### Image URL

`landmark_image_path` is not a full URL.

Build the image URL like this:

```txt
{base_domain}/storage/{landmark_image_path}
```

Local example:

```txt
http://127.0.0.1:9000/storage/student-landmarks/file.png
```

## Updating Trip Status

All status update endpoints are protected.

Recommended body for all status updates:

```json
{
  "direction": "outbound",
  "notes": "Optional note"
}
```

Always send the current `direction` from the trip screen.

### Outbound buttons

Use these in outbound trip screen.

#### Student picked up from home

```http
POST /driver/students/{student_id}/picked-up
```

Body:

```json
{
  "direction": "outbound"
}
```

Saved status:

```txt
picked_up
```

#### Student arrived at university

```http
POST /driver/students/{student_id}/arrived-at-university
```

Body:

```json
{
  "direction": "outbound"
}
```

Saved status:

```txt
arrived_at_university
```

### Return buttons

Use these in return trip screen.

#### Student picked up from university

```http
POST /driver/students/{student_id}/picked-up-from-university
```

Body:

```json
{
  "direction": "return"
}
```

Saved status:

```txt
picked_up_from_university
```

#### Student dropped off home

```http
POST /driver/students/{student_id}/dropped-off-home
```

Body:

```json
{
  "direction": "return"
}
```

Saved status:

```txt
dropped_off_home
```

### Shared buttons

These can be used in outbound or return screen.

#### Student absent

```http
POST /driver/students/{student_id}/absent
```

Body:

```json
{
  "direction": "outbound",
  "notes": "Student did not come"
}
```

Saved status:

```txt
absent
```

#### Student not found

```http
POST /driver/students/{student_id}/not-found
```

Body:

```json
{
  "direction": "return",
  "notes": "Could not find student"
}
```

Saved status:

```txt
not_found
```

### Status update success response

```json
{
  "message": "Trip status updated."
}
```

### Forbidden response

If the student is not assigned to this driver, not approved, not paid, or driver is inactive:

```json
{
  "message": "This student is not available for the current driver."
}
```

## Recommended Driver App Flow

1. Open app.
2. Driver enters phone.
3. Call `POST /driver/auth/request-otp`.
4. Driver enters OTP.
5. Call `POST /driver/auth/verify-otp`.
6. Save token.
7. Call `GET /driver/me`.
8. Call `GET /driver/vehicle`.
9. Ask phone for GPS permission.
10. Driver chooses trip screen:
    - Morning outbound
    - Morning return
    - Evening outbound
    - Evening return
11. Call `GET /driver/trips` with GPS and direction.
12. Show students ordered by `distance_km`.
13. For each student:
    - show name
    - phone
    - area
    - address
    - landmark image
    - route.from
    - route.to
    - current_trip_status
14. Driver updates status using the buttons.
15. Refresh `GET /driver/trips` after each status update.

## Important Implementation Notes

- The app must send current GPS to `/driver/trips`.
- The backend does not automatically decide current trip by the device clock.
- The app chooses `direction` and the university `transport_schedule_id` selected by the driver.
- Omitting `transport_schedule_id` keeps backward compatibility and returns all schedules for that direction.
- `university_service_types` contains the transport options enabled by admin for the university.
- `service_type` decides whether student appears in outbound, return, or both.
- University branch coordinates are required. The return route starts from the saved branch latitude/longitude.
- Use `/driver/trips`, not `/driver/students`, for the actual route list.
- `distance_km` is already calculated by backend.
- If `current_trip_status` is not null, show it in the card.
- The driver can call the same status endpoint again; backend updates today's status for same student and direction.
# Operational trip workflow (required for the new app)

The driver app must use an operational `trip_id` so student statuses from different trips on the same day never mix.

1. Load the driver's trip cards with `GET /driver/trips/available`.
2. Start the selected card with `POST /driver/trips/start` and send the card's `transport_schedule_ids`, `university_branch_id`, and `direction`.
3. Save the returned `trip_id` for the active trip screen.
4. Load ordered students using `GET /driver/trips?...&trip_id={trip_id}`.
5. Send `trip_id` and `direction` with every student status action.

Example start request:

```json
{
  "transport_schedule_ids": [12, 15],
  "university_branch_id": 3,
  "direction": "outbound"
}
```

Example status request:

```json
{
  "trip_id": 50,
  "direction": "outbound",
  "notes": ""
}
```

The backend completes an outbound trip when every student is `arrived_at_university`, `absent`, or `not_found`. A return trip completes when every student is `dropped_off_home`, `absent`, or `not_found`.

Schedules with the same university branch, direction, and time are merged into one card. This means an outbound-only student at 12:00 and a round-trip student whose outbound time is 12:00 appear together in the same operational trip.
