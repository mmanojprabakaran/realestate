<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case REGISTRATION = 'REGISTRATION';
    case PASSWORD_RESET = 'PASSWORD_RESET';
    case LOGIN = 'LOGIN';
}
