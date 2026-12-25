<?php

namespace App\Services\Users;

enum DeleteUserResult
{
    case Deleted;
    case CannotDeleteYourself;
}
