<?php

namespace App\Http\Resources\Users;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * O usuário como a tela de usuários precisa dele: para abrir o painel de edição e o modal de exclusão.
 */
class UserRecordResource extends JsonResource
{
    /**
     * Campos do formulário em branco: a lista única de campos do painel.
     *
     * @return array<string, mixed>
     */
    public static function blankValues(): array
    {
        return [
            'name' => '',
            'email' => '',
            'password' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'label' => $user->name,
            'updateUrl' => route('users.update', $user->id),
            'deleteUrl' => route('users.destroy', $user->id),
            // A senha nunca volta para a tela: o campo começa em branco
            'values' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
        ];
    }
}
