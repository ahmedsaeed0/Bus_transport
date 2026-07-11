# مشروع إدارة ترحيل الطالبات الجامعيات — MVP

أنت تعمل على مشروع Laravel بسيط لإدارة ترحيل الطالبات الجامعيات.

المشروع MVP وميزانيته محدودة، لذلك المطلوب تنفيذ مباشر ونظيف بدون Over-engineering.

## التقنيات

* Laravel 13
* PHP 8.4
* PostgreSQL
* Filament 4
* Spatie Laravel Permission
* Laravel Sanctum للـAPI

لا تضف Packages إضافية بدون حاجة حقيقية.

\---

# فكرة المشروع

الطالبة تسجل من خلال الويب، ثم تدخل بياناتها وتقدم طلب اشتراك.

الإدارة تراجع الطلب، تسجل الدفع يدويًا، ثم تربط الطالبة بسائق.

السائق سيستخدم تطبيق مستقبلًا، والمطلوب حاليًا تجهيز REST API فقط.

\---

# أنواع المستخدمين

## الطالبة

تستطيع:

* إنشاء حساب.
* تسجيل الدخول برقم الهاتف.
* تأكيد الهاتف بواسطة OTP.
* اختيار الجامعة.
* اختيار فرع الجامعة.
* اختيار الفترة:

  * morning
  * evening
* اختيار نوع الخدمة:

  * outbound
  * return
  * round\_trip
* تحديد موقع المنزل:

  * latitude
  * longitude
* كتابة العنوان.
* رفع صورة المنزل أو أقرب معلم.
* تقديم الطلب.
* مشاهدة حالة الطلب.
* مشاهدة سبب الرفض.
* مشاهدة حالة الدفع.
* بعد القبول والتوزيع، مشاهدة:

  * اسم السائق.
  * رقم الهاتف.
  * بيانات المركبة.
  * رقم اللوحة.
  * اللون.
  * النوع.

الطالبة لا تستطيع تغيير السائق أو إلغاء الرحلة اليومية.

## السائق

يتم إنشاء حسابه من لوحة الإدارة.

يستخدم API فقط ولا يدخل Filament.

يستطيع:

* تسجيل الدخول برقم الهاتف كلمه السر,.
* مشاهدة الطالبات المرتبطات به.
* مشاهدة موقع كل طالبة.
* مشاهدة صورة المنزل.
* مشاهدة الملاحظات.
* ترتيب الطالبات حسب الأقرب من موقعه الحالي.
* تسجيل:

  * picked\_up
  * arrived\_at\_university
  * picked\_up\_from\_university
  * dropped\_off\_home
  * absent
  * not\_found

## الإدارة

تستخدم Filament.

تستطيع:

* إدارة الطالبات.
* قبول الطلب.
* رفض الطلب مع كتابة السبب.
* إدارة الجامعات والفروع.
* إدارة المناطق.
* إدارة السائقين والمركبات.
* ربط الطالبة بسائق.
* نقل الطالبة إلى سائق آخر.
* تسجيل الدفع يدويًا.
* مشاهدة حالة الطالبات والرحلات.

\---

# الجداول المطلوبة

## users

* id
* name
* phone
* password
* phone\_verified\_at
* user\_type:

  * student
  * driver
  * admin
* timestamps

## students

* id
* user\_id
* university\_id
* university\_branch\_id
* area\_id
* driver\_id nullable
* study\_period:

  * morning
  * evening
* service\_type:

  * outbound
  * return
  * round\_trip
* address
* latitude
* longitude
* landmark\_image\_path
* notes nullable
* application\_status:

  * draft
  * pending
  * approved
  * rejected
  * suspended
* rejection\_reason nullable
* payment\_status:

  * paid
  * unpaid
* timestamps

استخدم driver\_id مباشرة داخل students لأن المشروع MVP ولا يحتاج حاليًا تاريخ إسناد معقد.

## universities

* id
* name
* is\_active
* timestamps

## university\_branches

* id
* university\_id
* name
* address
* latitude
* longitude
* is\_active
* timestamps

## areas

* id
* name
* is\_active
* timestamps

## drivers

* id
* user\_id
* status:

  * active
  * inactive
* timestamps

## vehicles

* id
* driver\_id unique
* plate\_number
* vehicle\_type
* color
* capacity default 13
* status:

  * active
  * inactive
* timestamps

كل سائق لديه مركبة واحدة فقط.

## student\_trip\_statuses

هذا الجدول يسجل حالة الطالبة اليومية.

* id
* student\_id
* driver\_id
* trip\_date
* direction:

  * outbound
  * return
* period:

  * morning
  * evening
* status:

  * pending
  * picked\_up
  * arrived\_at\_university
  * picked\_up\_from\_university
  * dropped\_off\_home
  * absent
  * not\_found
* notes nullable
* updated\_by
* timestamps

Unique Constraint:

* student\_id
* trip\_date
* direction

\---

# OTP

أنشئ Interface فقط بدون ربط فعلي بمنصة WhatsApp.

مثال:

```php
interface OtpSender
{
    public function send(string $phone, string $otp): void;
}
```

أنشئ LogOtpSender للتطوير.

لا تربط مزود خارجي الآن.

وفر:

* request OTP
* verify OTP
* مدة صلاحية OTP
* منع المحاولات الكثيرة
* Rate Limit بسيط

\---

# حالات الطلب

```text
draft
pending
approved
rejected
suspended
```

القواعد:

* الطالبة تعدل الطلب فقط عندما يكون draft.
* عند الإرسال يصبح pending.
* الإدارة توافق أو ترفض.
* عند الرفض يجب كتابة rejection\_reason.
* approved لا يعني paid.
* الطالبة لا تظهر للسائق إلا إذا:

  * approved
  * paid
  * driver\_id موجود
  * السائق active

\---

# الدفع

الدفع يدوي فقط.

لا تنشئ نظام Billing معقد.

داخل student:

```text
payment\_status = paid أو unpaid
```

وأضف جدول بسيط:

## payments

* id
* student\_id
* amount
* payment\_date
* payment\_method nullable
* reference\_number nullable
* notes nullable
* received\_by
* timestamps

عند تسجيل دفعة، يتم تحديث payment\_status إلى paid.

\---

# سعة المركبة

السعة الافتراضية 13.

عند ربط طالبة بسائق:

* احسب عدد الطالبات المرتبطات بالسائق.
* إذا وصل العدد إلى capacity:

  * اعرض تحذير.
  * امنع الحفظ.
* لا يسمح بالتجاوز.

لا تحتاج Locking معقد في النسخة الحالية، لكن نفذ التحقق Backend-side وليس داخل الواجهة فقط.

\---

# ترتيب الطالبات حسب الأقرب

استخدم Haversine Formula.

الـAPI يستقبل:

* driver\_latitude
* driver\_longitude

ثم يعيد الطالبات المرتبطات بالسائق مرتبات حسب المسافة.

لا تستخدم Google Maps API.

لا تخزن موقع السائق.

\---

# Filament Resources

أنشئ فقط:

* StudentsResource
* DriversResource
* VehiclesResource
* UniversitiesResource
* UniversityBranchesResource
* AreasResource
* PaymentsResource
* UsersResource

داخل StudentsResource وفر Actions:

* approve
* reject
* mark paid
* assign driver
* change driver
* suspend

وفر Filters:

* application status
* payment status
* university
* branch
* area
* driver
* study period
* service type

\---

# صلاحيات Spatie

استخدم أدوار بسيطة:

* super\_admin
* admin
* accountant

الصلاحيات الأساسية:

* manage\_students
* approve\_students
* reject\_students
* manage\_drivers
* manage\_vehicles
* manage\_universities
* manage\_areas
* manage\_payments
* view\_reports

السائق لا يحتاج Spatie داخل لوحة الإدارة.

\---

# Driver API

ضع الـAPI تحت:

```text
/api/v1/driver
```

Endpoints:

```text
POST /auth/request-otp
POST /auth/verify-otp
POST /auth/logout

GET /me
GET /vehicle
GET /students
GET /students/nearest

POST /students/{student}/picked-up
POST /students/{student}/arrived-at-university
POST /students/{student}/picked-up-from-university
POST /students/{student}/dropped-off-home
POST /students/{student}/absent
POST /students/{student}/not-found
```

كل Endpoint يجب أن يتأكد أن الطالبة مرتبطة بالسائق الحالي.

استخدم:

* Sanctum
* Form Requests
* API Resources
* Policies أو Authorization checks واضحة

لا ترجع Model مباشرة.

\---

# التقارير البسيطة

داخل Filament أنشئ Widgets أو Pages تعرض:

* عدد الطالبات.
* عدد الطلبات pending.
* عدد approved.
* عدد paid.
* عدد unpaid.
* عدد الطالبات لكل سائق.
* عدد حالات picked\_up.
* عدد absent.
* عدد not\_found.
* عدد arrived\_at\_university.
* عدد dropped\_off\_home.

وفر فلترة بالتاريخ والسائق.

لا تنشئ نظام تقارير معقد.

\---

# قواعد التنفيذ

1. افحص المشروع أولًا.
2. لا تعدل ملفات غير مرتبطة.
3. لا تضف Package بدون حاجة.
4. استخدم Enums للحالات.
5. استخدم Form Requests.
6. ضع Business Logic البسيط داخل Actions.
7. لا تضع كود طويل داخل Filament Resource.
8. استخدم Transactions فقط في:

   * قبول الطلب مع تحديثات مرتبطة.
   * تسجيل الدفع.
   * تغيير السائق.
9. أضف Foreign Keys وIndexes الأساسية.
10. أضف Feature Tests للعمليات المهمة.
11. لا تنشئ تطبيق الهاتف.
12. لا تربط WhatsApp فعليًا.
13. لا تستخدم Microservices أو CQRS أو Repository Pattern.
14. لا تبالغ في Architecture.

\---

# مراحل التنفيذ

## المرحلة 1

* Authentication
* OTP
* Users
* Students

## المرحلة 2

* Universities
* Branches
* Areas
* Student Application

## المرحلة 3

* Drivers
* Vehicles
* Assign Driver
* Vehicle Capacity

## المرحلة 4

* Payments
* Filament Actions
* Dashboard

## المرحلة 5

* Driver API
* Haversine sorting
* Trip status updates

## المرحلة 6

* Reports
* Tests
* Final cleanup

ابدأ أولًا بعرض:

* الجداول النهائية.
* العلاقات.
* الملفات التي ستنشئها.
* خطة التنفيذ المختصرة.

بعد ذلك ابدأ التنفيذ مرحلة مرحلة.

