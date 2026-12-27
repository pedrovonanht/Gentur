<?php

namespace App\Models;

use App\Enums\BrazilianState;
use App\Enums\LicenseCategory;
use Carbon\CarbonInterface;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property CarbonInterface $birth_date
 * @property BrazilianState $state
 * @property bool $has_license
 * @property LicenseCategory|null $license_category
 * @property CarbonInterface|null $license_expires_at
 */
class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'birth_date',
        'registration_number',
        'cpf',
        'rg',
        'photo_path',
        'zip_code',
        'street',
        'number',
        'city',
        'state',
        'email',
        'phone',
        'has_license',
        'license_category',
        'license_number',
        'license_expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'state' => BrazilianState::class,
            'has_license' => 'boolean',
            'license_category' => LicenseCategory::class,
            'license_expires_at' => 'date',
        ];
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * Endereço público da foto de perfil; null quando o motorista não tem foto.
     */
    public function photoUrl(): ?string
    {
        if ($this->photo_path === null) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }
}
