<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

/**
 * O estado inicial do painel lateral das telas de CRUD (ver resources/js/crud-page.js).
 *
 * Na primeira visita o painel está fechado, no modo create. Se o formulário voltou com erro de validação,
 * o painel reabre com o que a pessoa tinha digitado, no modo em que ela estava:
 * - create: nenhum registro no painel;
 * - edit: o registro estava aberto no formulário;
 * - details: o registro estava aberto nos detalhes. O formulário de detalhes avisa isso com o campo oculto panel=details.
 *
 * Um registro pedido pela URL (ex.: /drivers?driver=3, o link do sino) abre o painel na edição, sem erro de validação.
 */
class CrudPanelState
{
    /**
     * @param  array<string, mixed>  $blankValues  os campos do formulário em branco
     * @param  array<string, mixed>|null  $editedRecord  o registro que estava aberto no painel; null se não havia nenhum
     * @param  array<string, mixed>|null  $recordFromUrl  o registro pedido pela URL; null se a URL não pediu nenhum
     * @return array<string, mixed>
     */
    public static function make(Request $request, string $createUrl, array $blankValues, ?array $editedRecord, ?array $recordFromUrl = null): array
    {
        $panelState = [
            'createUrl' => $createUrl,
            'blank' => $blankValues,
            'mode' => CrudPanelMode::Create->value,
            'open' => false,
            'item' => null,
            'values' => [],
        ];

        if (! self::formCameBackWithErrors($request)) {
            if ($recordFromUrl !== null) {
                $panelState['mode'] = CrudPanelMode::Edit->value;
                $panelState['open'] = true;
                $panelState['item'] = $recordFromUrl;
                $panelState['values'] = $recordFromUrl['values'];
            }

            return $panelState;
        }

        $panelState['mode'] = self::reopenedMode($request, $editedRecord)->value;
        $panelState['open'] = true;
        $panelState['item'] = $editedRecord;
        $panelState['values'] = self::typedValues($request, $blankValues);

        return $panelState;
    }

    private static function formCameBackWithErrors(Request $request): bool
    {
        $errors = $request->session()->get('errors');

        return $errors instanceof ViewErrorBag && $errors->any();
    }

    /**
     * @param  array<string, mixed>|null  $editedRecord
     */
    private static function reopenedMode(Request $request, ?array $editedRecord): CrudPanelMode
    {
        if ($editedRecord === null) {
            return CrudPanelMode::Create;
        }

        if ($request->old('panel') === CrudPanelMode::Details->value) {
            return CrudPanelMode::Details;
        }

        return CrudPanelMode::Edit;
    }

    /**
     * @param  array<string, mixed>  $blankValues
     * @return array<string, mixed>
     */
    private static function typedValues(Request $request, array $blankValues): array
    {
        $typedValues = [];

        foreach ($blankValues as $field => $blank) {
            $typedValues[$field] = $request->old($field, $blank);
        }

        return $typedValues;
    }
}
