<?php

namespace App\Services\Trips;

/**
 * Como terminou a tentativa de criar ou editar uma viagem: salvou ou bateu em uma regra de negócio.
 */
enum SaveTripResult
{
    case Saved;
    case DriverWithoutLicense;
    case MotorcycleLicense;
    case LicenseCategoryNotAllowed;
    case LicenseExpiresBeforeTrip;
    case VehicleBusy;
    case DriverBusy;
}
