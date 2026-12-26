<?php

namespace App\Support;

/**
 * Os modos do painel lateral das telas de CRUD (ver CrudPanelState e resources/js/crud-page.js).
 */
enum CrudPanelMode: string
{
    case Create = 'create';
    case Edit = 'edit';
    case Details = 'details';
}
