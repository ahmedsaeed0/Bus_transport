@extends('layouts.app')

@section('title', 'لوحة الطالبة')
@section('topbar-sub', 'لوحة الطالبة')

@php
    $statusLabels = [
        'draft' => 'مسودة',
        'pending' => 'قيد المراجعة',
        'approved' => 'مقبول',
        'rejected' => 'مرفوض',
        'suspended' => 'موقوف',
    ];

    $paymentLabels = [
        'unpaid' => 'غير مدفوع',
        'paid' => 'مدفوع',
    ];

    $currentStatus = $student?->application_status?->value ?? $student?->application_status;
    $paymentStatus = $student?->payment_status?->value ?? $student?->payment_status;
    $hasDriver = (bool) $student?->driver;
    $canSubmit = ! $student;

    $statusBadge = match ($currentStatus) {
        'approved' => 'badge--ok',
        'pending' => 'badge--wait',
        'rejected', 'suspended' => 'badge--bad',
        default => 'badge--neutral',
    };

    // حالة كل خطوة: done | current | failed | upcoming
    $steps = [
        ['label' => 'تقديم الطلب', 'state' => $student ? 'done' : 'current'],
        ['label' => 'مراجعة الإدارة', 'state' => match (true) {
            ! $student => 'upcoming',
            $currentStatus === 'rejected' => 'failed',
            $currentStatus === 'pending' => 'current',
            default => 'done',
        }],
        ['label' => 'قبول الطلب', 'state' => match (true) {
            ! $student || in_array($currentStatus, ['draft', 'pending', 'rejected'], true) => 'upcoming',
            $currentStatus === 'suspended' => 'failed',
            default => 'done',
        }],
        ['label' => 'تعيين السائق', 'state' => match (true) {
            $hasDriver => 'done',
            $currentStatus === 'approved' => 'current',
            default => 'upcoming',
        }],
    ];

    $branchesPayload = $universities->mapWithKeys(fn ($university) => [
        $university->id => $university->branches->map(fn ($branch) => [
            'id' => $branch->id,
            'name' => $branch->name,
        ])->values(),
    ]);

    // مواعيد الترحيل صارت خاصية للجامعة — تُعرض للطالبة فور اختيارها
    $schedulePayload = $universities->mapWithKeys(fn ($university) => [
        $university->id => $university->scheduleLabel(),
    ]);
@endphp

@section('topbar-actions')
    <form method="post" action="{{ route('student.logout') }}">
        @csrf
        <button class="btn btn--quiet" type="submit">تسجيل الخروج</button>
    </form>
@endsection

{{-- الخريطة مطلوبة فقط في شاشة النموذج، لا في شاشة الملخص --}}
@if ($canSubmit)
    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @endpush
@endif

@section('content')
    <div class="wrap stack-16">
        <div class="page-head">
            <h1>أهلًا {{ $user->name }}</h1>
            <p>{{ $student ? 'هذه حالة طلب الترحيل الخاص بكِ.' : 'أكملي بيانات طلب الترحيل ليتم مراجعته من الإدارة.' }}</p>
        </div>

        {{-- حالة الطلب --}}
        <section class="card" aria-label="حالة الطلب">
            <ol class="stepper">
                @foreach ($steps as $step)
                    <li class="step step--{{ $step['state'] }}">
                        <span class="step__dot">
                            @if ($step['state'] === 'done')
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 10.5l3.2 3.2L15 6.8"/>
                                </svg>
                            @elseif ($step['state'] === 'failed')
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                                    <path d="M6.5 6.5l7 7M13.5 6.5l-7 7"/>
                                </svg>
                            @else
                                {{ $loop->iteration }}
                            @endif
                        </span>
                        <span class="step__label">{{ $step['label'] }}</span>
                    </li>
                @endforeach
            </ol>

            <div class="tiles">
                <div class="tile">
                    <span class="tile__key">حالة الطلب</span>
                    <span class="tile__val">
                        <span class="badge {{ $statusBadge }}">
                            {{ $student ? ($statusLabels[$currentStatus] ?? $currentStatus) : 'لم يُقدَّم بعد' }}
                        </span>
                    </span>
                </div>
                <div class="tile">
                    <span class="tile__key">حالة الدفع</span>
                    <span class="tile__val">
                        <span class="badge {{ $paymentStatus === 'paid' ? 'badge--ok' : 'badge--neutral' }}">
                            {{ $paymentLabels[$paymentStatus] ?? 'غير مدفوع' }}
                        </span>
                    </span>
                </div>
                <div class="tile">
                    <span class="tile__key">رقم الجوال</span>
                    <span class="tile__val tile__val--ltr">{{ $user->phone }}</span>
                </div>
            </div>
        </section>

        @include('partials.flash')

        @if ($student && ! $canSubmit)
            {{-- الطلب موجود: عرض الملخص --}}
            @if ($currentStatus === 'rejected')
                <div class="alert alert--error">
                    <span class="alert__icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <circle cx="10" cy="10" r="8"/><path d="M10 6.5v5M10 14h.01"/>
                        </svg>
                    </span>
                    <div class="alert__body">
                        <div><strong>تم رفض الطلب.</strong></div>
                        @if ($student->rejection_reason)
                            <div>السبب: {{ $student->rejection_reason }}</div>
                        @endif
                        <div>للتعديل أو إعادة التقديم، تواصلي مع إدارة الترحيل.</div>
                    </div>
                </div>
            @elseif ($currentStatus === 'suspended')
                <div class="alert alert--error">
                    <span class="alert__icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <circle cx="10" cy="10" r="8"/><path d="M8 7.5v5M12 7.5v5"/>
                        </svg>
                    </span>
                    <div class="alert__body"><strong>الطلب موقوف حاليًا.</strong> تواصلي مع إدارة الترحيل لمعرفة التفاصيل.</div>
                </div>
            @elseif ($currentStatus === 'pending')
                <div class="alert alert--info">
                    <span class="alert__icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <circle cx="10" cy="10" r="8"/><path d="M10 6v4.3l2.8 1.7"/>
                        </svg>
                    </span>
                    <div class="alert__body">تم استلام طلبكِ وهو الآن قيد المراجعة. سيظهر السائق هنا بعد الاعتماد.</div>
                </div>
            @endif

            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">بيانات طلبكِ</h2>
                    <p class="card__desc">هذه البيانات كما سجّلتها. لتعديلها تواصلي مع الإدارة.</p>
                </div>
                <div class="card__body">
                    <div class="dl">
                        <div class="dl__row"><span class="dl__key">الجامعة</span><span class="dl__val">{{ $student->university?->name }}</span></div>
                        <div class="dl__row"><span class="dl__key">فرع الجامعة</span><span class="dl__val">{{ $student->branch?->name }}</span></div>
                        <div class="dl__row"><span class="dl__key">منطقة السكن</span><span class="dl__val">{{ $student->area?->name }}</span></div>
                        <div class="dl__row">
                            <span class="dl__key">مواعيد الترحيل</span>
                            <span class="dl__val">{{ $student->university?->scheduleLabel() ?? 'تحددها الإدارة' }}</span>
                        </div>
                        <div class="dl__row"><span class="dl__key">نوع الخدمة</span><span class="dl__val">{{ $student->service_type?->getLabel() ?? $student->service_type }}</span></div>
                        <div class="dl__row"><span class="dl__key">العنوان</span><span class="dl__val">{{ $student->address }}</span></div>
                        @if ($student->notes)
                            <div class="dl__row"><span class="dl__key">ملاحظاتك</span><span class="dl__val">{{ $student->notes }}</span></div>
                        @endif
                    </div>

                    @if ($student->driver)
                        <div class="driver">
                            <span class="driver__avatar" aria-hidden="true">{{ mb_substr($student->driver->user?->name ?? 'س', 0, 1) }}</span>
                            <div>
                                <div class="driver__name">{{ $student->driver->user?->name }}</div>
                                <div class="driver__meta">{{ $student->driver->user?->phone }}</div>
                                @if ($student->driver->vehicle)
                                    <div class="driver__meta" style="direction: rtl">
                                        {{ $student->driver->vehicle->vehicle_type }} &middot;
                                        {{ $student->driver->vehicle->color }} &middot;
                                        لوحة {{ $student->driver->vehicle->plate_number }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @else
            {{-- لا يوجد طلب: نموذج التقديم --}}
            <form method="post" action="{{ route('student.application.store') }}" enctype="multipart/form-data">
                @csrf

                <section class="card">
                    <div class="card__head">
                        <h2 class="card__title">طلب الترحيل</h2>
                        <p class="card__desc">أربعة أقسام قصيرة. تُراجع الإدارة الطلب بعد الإرسال.</p>
                    </div>

                    <div class="section">
                        <div class="section__inner">
                            <div class="section__head">
                                <span class="section__num">1</span>
                                <div>
                                    <h3 class="section__title">بيانات الجامعة</h3>
                                    <p class="section__note">الفروع تظهر حسب الجامعة المختارة.</p>
                                </div>
                            </div>

                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="university_id">الجامعة</label>
                                    <select class="select" id="university_id" name="university_id" required>
                                        <option value="">اختاري الجامعة</option>
                                        @foreach ($universities as $university)
                                            <option value="{{ $university->id }}" @selected(old('university_id', $student?->university_id) == $university->id)>{{ $university->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="field">
                                    <label class="label" for="university_branch_id">فرع الجامعة</label>
                                    <select class="select" id="university_branch_id" name="university_branch_id" required data-current="{{ old('university_branch_id', $student?->university_branch_id) }}">
                                        <option value="">اختاري الفرع</option>
                                    </select>
                                </div>

                                <div class="field col-full" id="schedule-box" hidden>
                                    <div class="alert alert--info" style="margin-bottom: 0">
                                        <span class="alert__icon" aria-hidden="true">
                                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                                <circle cx="10" cy="10" r="8"/><path d="M10 6v4.3l2.8 1.7"/>
                                            </svg>
                                        </span>
                                        <div class="alert__body">
                                            مواعيد الترحيل لهذه الجامعة: <strong id="schedule-text"></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="section">
                        <div class="section__inner">
                            <div class="section__head">
                                <span class="section__num">2</span>
                                <div>
                                    <h3 class="section__title">تفاصيل الترحيل</h3>
                                    <p class="section__note">مواعيد الذهاب والعودة ثابتة حسب الجامعة التي اخترتِها.</p>
                                </div>
                            </div>

                            <div class="grid-2">
                                <div class="field">
                                    <label class="label" for="service_type">نوع الخدمة</label>
                                    <select class="select" id="service_type" name="service_type" required>
                                        <option value="outbound" @selected(old('service_type', $student?->service_type?->value) === 'outbound')>ذهاب فقط</option>
                                        <option value="return" @selected(old('service_type', $student?->service_type?->value) === 'return')>عودة فقط</option>
                                        <option value="round_trip" @selected(old('service_type', $student?->service_type?->value) === 'round_trip')>ذهاب وعودة</option>
                                    </select>
                                </div>

                                <div class="field col-full">
                                    <label class="label" for="area_id">منطقة السكن</label>
                                    <select class="select" id="area_id" name="area_id" required>
                                        <option value="">اختاري المنطقة</option>
                                        @foreach ($areas as $area)
                                            <option value="{{ $area->id }}" @selected(old('area_id', $student?->area_id) == $area->id)>{{ $area->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="section">
                        <div class="section__inner">
                            <div class="section__head">
                                <span class="section__num">3</span>
                                <div>
                                    <h3 class="section__title">موقع السكن</h3>
                                    <p class="section__note">الموقع الدقيق يساعد السائق في الوصول لكِ بسرعة.</p>
                                </div>
                            </div>

                            <div class="field">
                                <label class="label" for="address">وصف البيت أو أقرب معلم</label>
                                <textarea class="textarea" id="address" name="address" required placeholder="مثال: جوار مدرسة النور، الشارع الثالث، البيت الأزرق">{{ old('address', $student?->address) }}</textarea>
                            </div>

                            <div class="field">
                                <span class="label">تحديد الموقع على الخريطة</span>
                                <div class="map-actions">
                                    <button class="btn btn--ghost" id="detect-location" type="button">
                                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M10 17.5s5.5-5 5.5-9a5.5 5.5 0 10-11 0c0 4 5.5 9 5.5 9z"/><circle cx="10" cy="8.5" r="2"/>
                                        </svg>
                                        تحديد موقعي الآن
                                    </button>
                                </div>
                                <div id="student-map" class="map"></div>
                                <div class="hint" id="location-hint">اضغطي على الخريطة أو اسحبي العلامة لتحديد الموقع بدقة.</div>
                                <input id="latitude" name="latitude" type="hidden" value="{{ old('latitude', $student?->latitude) }}" required>
                                <input id="longitude" name="longitude" type="hidden" value="{{ old('longitude', $student?->longitude) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="section">
                        <div class="section__inner">
                            <div class="section__head">
                                <span class="section__num">4</span>
                                <div>
                                    <h3 class="section__title">المرفقات والملاحظات</h3>
                                    <p class="section__note">صورة واضحة للمعلم القريب أو للمستند المطلوب.</p>
                                </div>
                            </div>

                            <div class="field">
                                <label class="label" for="landmark_image">صورة المعلم أو المستند</label>
                                <input class="file" id="landmark_image" name="landmark_image" type="file" accept="image/*" @required(! $student?->landmark_image_path)>
                                <div class="hint">
                                    @if ($student?->landmark_image_path)
                                        تم رفع صورة سابقًا. ارفعي صورة جديدة فقط للتعديل.
                                    @else
                                        الحد الأقصى 4 ميجابايت.
                                    @endif
                                </div>
                            </div>

                            <div class="field">
                                <label class="label" for="notes">ملاحظات إضافية (اختياري)</label>
                                <textarea class="textarea" id="notes" name="notes" placeholder="أي تفاصيل تساعد الإدارة أو السائق">{{ old('notes', $student?->notes) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="submit-bar">
                        <p class="submit-bar__note">بعد الإرسال يصبح الطلب قيد المراجعة، ولا يمكن تعديله إلا عبر الإدارة.</p>
                        <button class="btn btn--primary" type="submit">إرسال الطلب للمراجعة</button>
                    </div>
                </section>
            </form>
        @endif
    </div>
@endsection

@if ($canSubmit)
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const branchesByUniversity = @json($branchesPayload);
        const scheduleByUniversity = @json($schedulePayload);
        const universitySelect = document.getElementById('university_id');
        const branchSelect = document.getElementById('university_branch_id');
        const scheduleBox = document.getElementById('schedule-box');
        const scheduleText = document.getElementById('schedule-text');

        function refreshSchedule() {
            if (!scheduleBox || !scheduleText) {
                return;
            }

            const label = scheduleByUniversity[universitySelect?.value];

            if (label) {
                scheduleText.textContent = label;
                scheduleBox.hidden = false;
            } else {
                scheduleBox.hidden = true;
            }
        }

        function refreshBranches() {
            if (!universitySelect || !branchSelect) {
                return;
            }

            const selectedUniversity = universitySelect.value;
            const currentBranch = branchSelect.dataset.current;
            const branches = branchesByUniversity[selectedUniversity] || [];

            branchSelect.innerHTML = '<option value="">اختاري الفرع</option>';

            branches.forEach((branch) => {
                const option = document.createElement('option');
                option.value = branch.id;
                option.textContent = branch.name;
                option.selected = String(branch.id) === String(currentBranch);
                branchSelect.appendChild(option);
            });
        }

        universitySelect?.addEventListener('change', () => {
            branchSelect.dataset.current = '';
            refreshBranches();
            refreshSchedule();
        });
        refreshBranches();
        refreshSchedule();

        const mapElement = document.getElementById('student-map');

        if (mapElement) {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const detectLocationButton = document.getElementById('detect-location');
            const locationHint = document.getElementById('location-hint');
            const hasSavedLocation = Boolean(latInput.value && lngInput.value);
            const defaultLat = Number(latInput.value || 15.5007);
            const defaultLng = Number(lngInput.value || 32.5599);
            const map = L.map('student-map').setView([defaultLat, defaultLng], 13);
            const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);

            function setLocation(lat, lng) {
                latInput.value = lat.toFixed(7);
                lngInput.value = lng.toFixed(7);
                marker.setLatLng([lat, lng]);
                locationHint.textContent = 'تم تحديد الموقع بنجاح. يمكنكِ تعديل العلامة إذا احتجتِ.';
            }

            map.on('click', (event) => setLocation(event.latlng.lat, event.latlng.lng));
            marker.on('dragend', () => {
                const position = marker.getLatLng();
                setLocation(position.lat, position.lng);
            });

            function detectCurrentLocation() {
                if (!navigator.geolocation) {
                    locationHint.textContent = 'المتصفح لا يدعم تحديد الموقع. استخدمي الخريطة يدويًا.';
                    return;
                }

                locationHint.textContent = 'جارٍ تحديد موقعك الحالي...';
                detectLocationButton.disabled = true;

                navigator.geolocation.getCurrentPosition((position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    map.setView([lat, lng], 17);
                    setLocation(lat, lng);
                    detectLocationButton.disabled = false;
                }, () => {
                    locationHint.textContent = 'تعذر تحديد الموقع تلقائيًا. يمكنكِ اختيار المكان من الخريطة.';
                    detectLocationButton.disabled = false;
                }, {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0,
                });
            }

            detectLocationButton?.addEventListener('click', detectCurrentLocation);

            if (!hasSavedLocation) {
                detectCurrentLocation();
            }
        }
    </script>
@endpush
@endif
