<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Models\Student;
use App\Models\University;

/**
 * يطبّق سياسة الجامعة على الطلب لحظة تقديمه.
 * تُستدعى من مسار الويب ومن مسار الـ API معًا حتى لا يختلف السلوك بينهما.
 */
class ApplicationIntake
{
    public function __construct(private readonly DriverAssigner $drivers) {}

    /**
     * الحالة الابتدائية للطلب حسب إعدادات الجامعة.
     *
     * @return array{application_status: ApplicationStatus, payment_status: PaymentStatus}
     */
    public function initialStateFor(?University $university): array
    {
        $automaticIntake = $university?->hasAutomaticIntakeAt() ?? false;

        return [
            'application_status' => $automaticIntake
                ? ApplicationStatus::Approved
                : ApplicationStatus::Pending,
            'payment_status' => $automaticIntake
                ? PaymentStatus::Deferred
                : PaymentStatus::Unpaid,
        ];
    }

    /**
     * يُسند سائقًا تلقائيًا للطلبات المقبولة تلقائيًا.
     * لو لم يوجد سائق بسعة شاغرة يبقى الطلب مقبولًا بلا سائق لتُسنده الإدارة يدويًا.
     */
    public function assignDriverIfAutoApproved(Student $student): ?int
    {
        $student->loadMissing('university');

        if (! $student->university?->hasAutomaticIntakeAt()
            || $student->driver_id) {
            return null;
        }

        $driver = $this->drivers->pickFor($student);

        if (! $driver) {
            return null;
        }

        $student->update(['driver_id' => $driver->id]);

        return $driver->id;
    }

    /**
     * رسالة الحالة التي تُعرض للطالبة بعد التقديم.
     */
    public function statusMessageFor(Student $student): string
    {
        $student->loadMissing(['university', 'driver.user']);

        if ($student->application_status !== ApplicationStatus::Approved) {
            return 'تم تقديم الطلب بنجاح. طلبك الآن في انتظار موافقة الإدارة.';
        }

        if ($student->driver?->user?->name) {
            return 'تم قبول طلبك تلقائيًا، وتم تعيين السائق '.$student->driver->user->name.'.';
        }

        return 'تم قبول طلبك تلقائيًا. سيتم تعيين السائق قريبًا.';
    }
}
