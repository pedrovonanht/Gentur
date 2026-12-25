<?php

namespace App\Services\Auth;

enum LoginResult
{
    case Success;
    case InvalidCredentials;
    case Blocked;
    case TooManyAttempts;
}
