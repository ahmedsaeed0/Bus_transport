<?php

namespace App\Enums;

enum UserType: string
{
    case Student = 'student';
    case Driver = 'driver';
    case Admin = 'admin';
}
