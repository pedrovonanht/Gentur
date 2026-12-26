<?php

use App\Models\Vehicle;

describe('formatted plate', function () {
    it('puts the hyphen back in the old Brazilian format', function () {
        $vehicle = new Vehicle(['plate' => 'IVS2622']);

        expect($vehicle->formattedPlate())->toBe('IVS-2622');
    });

    it('keeps the Mercosul format as it is', function () {
        $vehicle = new Vehicle(['plate' => 'ABC1D23']);

        expect($vehicle->formattedPlate())->toBe('ABC1D23');
    });
});
