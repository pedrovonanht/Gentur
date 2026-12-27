<?php

namespace App\Services\Notifications;

use Carbon\CarbonImmutable;

/**
 * Um aviso do sino, pronto para a tela.
 */
final readonly class Notification
{
    /**
     * @param  string  $title  O tipo do aviso, em destaque (ex.: "CNH vencendo")
     * @param  string  $message  O texto mostrado no sino
     * @param  string  $url  A tela que resolve o problema
     * @param  string  $key  Identifica o aviso e o que ele avisa, sem a contagem de dias: o aviso só volta a ser novo quando a chave muda
     * @param  CarbonImmutable  $occurredAt  Desde quando o aviso vale: a tela mostra como "há 5 min"
     * @param  bool  $isNew  O usuário ainda não viu este aviso
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $key,
        public CarbonImmutable $occurredAt,
        public bool $isNew,
    ) {}
}
