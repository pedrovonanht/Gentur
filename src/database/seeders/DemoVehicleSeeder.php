<?php

namespace Database\Seeders;

use App\Enums\Amenity;
use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Seis veículos dos três tipos. Todos levam mais de 8 passageiros, então quem dirige precisa de CNH D ou E.
 */
class DemoVehicleSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            [
                'prefix' => '202',
                'name' => 'Ônibus Trucado 125',
                'plate' => 'IVS2622',
                'model' => 'Marcopolo Paradiso',
                'chassis' => 'Scania',
                'capacity' => 45,
                'type' => VehicleType::Bus,
                'seat_type' => SeatType::SemiSleeper,
                'year' => 2006,
                'amenities' => [Amenity::Internet, Amenity::Wc, Amenity::PowerOutlet],
            ],
            [
                'prefix' => '210',
                'name' => 'Ônibus Leito Serra',
                'plate' => 'RKT7C41',
                'model' => 'Marcopolo G7 1800 DD',
                'chassis' => 'Volvo',
                'capacity' => 40,
                'type' => VehicleType::Bus,
                'seat_type' => SeatType::Sleeper,
                'year' => 2019,
                'amenities' => Amenity::cases(),
            ],
            [
                'prefix' => '215',
                'name' => 'Ônibus Executivo Litoral',
                'plate' => 'QWE2F96',
                'model' => 'Comil Campione',
                'chassis' => 'Mercedes-Benz',
                'capacity' => 46,
                'type' => VehicleType::Bus,
                'seat_type' => SeatType::Executive,
                'year' => 2015,
                'amenities' => [Amenity::AirConditioning, Amenity::Wc, Amenity::Video],
            ],
            [
                'prefix' => '120',
                'name' => 'Micro Universitário',
                'plate' => 'JBM3D58',
                'model' => 'Volare W9',
                'chassis' => 'Agrale',
                'capacity' => 28,
                'type' => VehicleType::Minibus,
                'seat_type' => SeatType::Conventional,
                'year' => 2012,
                'amenities' => [Amenity::AirConditioning],
            ],
            [
                'prefix' => '125',
                'name' => 'Micro Executivo Campanha',
                'plate' => 'LHN5A83',
                'model' => 'Marcopolo Senior',
                'chassis' => 'Mercedes-Benz',
                'capacity' => 32,
                'type' => VehicleType::Minibus,
                'seat_type' => SeatType::Executive,
                'year' => 2017,
                'amenities' => [Amenity::Internet, Amenity::AirConditioning, Amenity::PowerOutlet],
            ],
            [
                'prefix' => '303',
                'name' => 'Van Executiva',
                'plate' => 'PXD9E07',
                'model' => 'Sprinter 416',
                'chassis' => 'Mercedes-Benz',
                'capacity' => 15,
                'type' => VehicleType::Van,
                'seat_type' => SeatType::Executive,
                'year' => 2021,
                'amenities' => [Amenity::Internet, Amenity::AirConditioning, Amenity::Fridge],
            ],
        ];

        foreach ($vehicles as $vehicle) {
            Vehicle::factory()->create([
                ...$vehicle,
                // O model guarda a lista de comodidades pelos valores ('wc', 'internet'...)
                'amenities' => array_map(fn (Amenity $amenity): string => $amenity->value, $vehicle['amenities']),
            ]);
        }
    }
}
