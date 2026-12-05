<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/** Parte do centro:configurar só da produção na rede interna (ADR 0009), com a opção --producao. */
trait ConfigurarProducao
{
    /**
     * RF-65: só HTTPS, com o endereço da VM; o proxy é o único que chega ao Joomla, então o IP de quem acessa vem do
     * cabeçalho dele (behind_loadbalancer).
     *
     * @return array<string, bool|int|string>
     */
    private function opcoesDaProducao(): array
    {
        $endereco = trim((string) getenv('CENTRO_ENDERECO'));
        if ($endereco === '' || str_contains($endereco, '/')) {
            throw new RuntimeException('Preencha CENTRO_ENDERECO com o IP ou o nome da VM, sem http://.');
        }

        return ['force_ssl' => 2, 'live_site' => 'https://' . $endereco, 'behind_loadbalancer' => true];
    }

    /** RF-66: sem agendador preguiçoso, as tarefas rodam pelo cron da VM. */
    private function desligarAgendadorPreguicoso(): void
    {
        $agendador = $this->extensao(['type' => 'component', 'element' => 'com_scheduler']);
        $parametros = new Registry($agendador->params);
        $parametros->set('lazy_scheduler.enabled', 0);
        $agendador->params = $parametros->toString();
        $this->gravar($agendador);
    }
}
