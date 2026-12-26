<?php

namespace App\Enums;

enum UserType: string
{
    case BUYER = 'BUYER';
    case SELLER = 'SELLER';
    case STAFF = 'STAFF';
}
