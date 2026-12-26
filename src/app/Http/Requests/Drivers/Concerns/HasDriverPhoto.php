<?php

namespace App\Http\Requests\Drivers\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * O que o formulário completo do motorista e o formulário só da foto têm em comum:
 * as regras do arquivo e o acesso a ele.
 */
trait HasDriverPhoto
{
    /**
     * @return list<string>
     */
    private function photoFormatRules(): array
    {
        return ['mimes:jpg,jpeg,png,webp', 'max:2048'];
    }

    /**
     * "uploaded" é o erro do PHP quando o arquivo passa do limite do servidor, que é o caso de uma foto grande demais.
     *
     * @return array<string, string>
     */
    private function photoMessages(): array
    {
        return [
            'photo.mimes' => 'A foto deve ser uma imagem JPG, PNG ou WEBP.',
            'photo.max' => 'A foto deve ter no máximo 2 MB.',
            'photo.uploaded' => 'A foto deve ter no máximo 2 MB.',
        ];
    }

    /**
     * A foto enviada, ou null quando o formulário veio sem foto.
     */
    public function photoFile(): ?UploadedFile
    {
        $photo = $this->file('photo');

        if ($photo instanceof UploadedFile) {
            return $photo;
        }

        return null;
    }
}
