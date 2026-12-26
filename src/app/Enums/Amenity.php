<?php

namespace App\Enums;

// A ordem dos cases é a ordem em que o design mostra as comodidades (Geladeira vem antes de Calefação)
enum Amenity: string
{
    case Internet = 'internet';
    case Wc = 'wc';
    case PowerOutlet = 'power_outlet';
    case AirConditioning = 'air_conditioning';
    case Fridge = 'fridge';
    case Heating = 'heating';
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
