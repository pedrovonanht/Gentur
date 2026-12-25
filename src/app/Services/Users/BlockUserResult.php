<?php

namespace App\Services\Users;

enum BlockUserResult
{
    case Blocked;
    case CannotBlockYourself;
}
