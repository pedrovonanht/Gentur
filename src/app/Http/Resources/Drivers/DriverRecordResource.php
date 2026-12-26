<?php

namespace App\Http\Resources\Drivers;

use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * O motorista como a tela de motoristas precisa dele: para abrir os painéis de detalhes e de edição e o modal de exclusão.
 */
class DriverRecordResource extends JsonResource
{
    /**
     * Campos do formulário em branco: a lista única de campos do painel.
     * A foto não entra: o navegador não devolve um arquivo escolhido, então ela nunca volta preenchida.
     * has_license começa em '1' (Sim), como no design.
     *
     * @return array<string, mixed>
     */
    public static function blankValues(): array
    {
        return [
            'name' => '',
            'birth_date' => '',
            'registration_number' => '',
            'cpf' => '',
            'rg' => '',
            'zip_code' => '',
            'street' => '',
            'number' => '',
            'city' => '',
            'state' => '',
            'email' => '',
            'phone' => '',
            'has_license' => '1',
            'license_category' => '',
            'license_number' => '',
            'license_expires_at' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Driver $driver */
        $driver = $this->resource;

        // Sem CNH, os campos dela voltam em branco para o formulário
        $licenseCategory = $driver->license_category === null ? '' : $driver->license_category->value;
        $licenseExpiresAt = $driver->license_expires_at === null ? '' : $driver->license_expires_at->toDateString();

        return [
            'id' => $driver->id,
            'label' => $driver->name,
            'updateUrl' => route('drivers.update', $driver->id),
            'deleteUrl' => route('drivers.destroy', $driver->id),
            'photoUpdateUrl' => route('drivers.photo.update', $driver->id),
            'photoUrl' => $driver->photoUrl(),
            // Datas no formato do campo de data do navegador (AAAA-MM-DD)
            'values' => [
                'name' => $driver->name,
                'birth_date' => $driver->birth_date->toDateString(),
                'registration_number' => $driver->registration_number,
                'cpf' => $driver->cpf,
                'rg' => $driver->rg,
                'zip_code' => $driver->zip_code,
                'street' => $driver->street,
                'number' => $driver->number,
                'city' => $driver->city,
                'state' => $driver->state->value,
                'email' => $driver->email,
                'phone' => $driver->phone,
                'has_license' => $driver->has_license ? '1' : '0',
                'license_category' => $licenseCategory,
                'license_number' => $driver->license_number ?? '',
                'license_expires_at' => $licenseExpiresAt,
            ],
        ];
    }
}
