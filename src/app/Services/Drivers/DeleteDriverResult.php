<?php

namespace App\Services\Drivers;

enum DeleteDriverResult
{
    case Deleted;
    case HasTrips;
}
