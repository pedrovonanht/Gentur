<?php

namespace App\Services\Auth;

enum FirstAccessResult
{
    case PasswordChanged;
    case SameAsTemporaryPassword;
}
