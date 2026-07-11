<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case StudentLogin = 'student_login';
    case DriverLogin = 'driver_login';
}
