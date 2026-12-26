<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

/**
 * O estado inicial do painel lateral das telas de CRUD (ver resources/js/crud-page.js).
 *
 * Na primeira visita o painel está fechado. Se o formulário voltou com erro de validação,
 * o painel reabre no mesmo modo (criando ou editando), com o que a pessoa tinha digitado.
 */
class CrudPanelState
{
    /**
     * @param  array<string, mixed>  $blankValues  os campos do formulário em branco
     * @param  array<string, mixed>|null  $editedRecord  o registro que estava sendo editado; null se estava criando
     * @return array<string, mixed>
     */
    public static function make(Request $request, string $createUrl, array $blankValues, ?array $editedRecord): array
    {
        $errors = $request->session()->get('errors');
        $formCameBackWithErrors = $errors instanceof ViewErrorBag && $errors->any();

        $typedValues = [];

        foreach ($blankValues as $field => $blank) {
            $typedValues[$field] = $request->old($field, $blank);
        }

        return [
            'createUrl' => $createUrl,
            'blank' => $blankValues,
            'open' => $formCameBackWithErrors,
            'item' => $formCameBackWithErrors ? $editedRecord : null,
            'values' => $formCameBackWithErrors ? $typedValues : [],
        ];
    }
}
