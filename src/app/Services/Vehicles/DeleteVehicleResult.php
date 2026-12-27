<?php

namespace App\Services\Vehicles;

enum DeleteVehicleResult
{
    case Deleted;
    case HasTrips;
}
