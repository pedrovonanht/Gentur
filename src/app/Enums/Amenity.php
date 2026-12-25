<?php

namespace App\Enums;

enum Amenity: string
{
    case Internet = 'internet';
    case Wc = 'wc';
    case PowerOutlet = 'power_outlet';
    case AirConditioning = 'air_conditioning';
    case Heating = 'heating';
    case Fridge = 'fridge';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Internet => 'Internet',
            self::Wc => 'WC',
            self::PowerOutlet => 'Tomada',
            self::AirConditioning => 'Ar Condicionado',
            self::Heating => 'Calefação',
            self::Fridge => 'Geladeira',
            self::Video => 'Vídeo',
        };
    }
}
