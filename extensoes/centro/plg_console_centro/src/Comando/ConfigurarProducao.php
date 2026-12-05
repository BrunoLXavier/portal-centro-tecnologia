<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\Registry\Registry;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

\defined('_JEXEC') or die;

/** Parte do centro:configurar só da produção na rede interna (ADR 0009), com a opção --producao. */
trait ConfigurarProducao
{
    /**
     * RF-65: só HTTPS, com o endereço da VM; o proxy é o único que chega ao Joomla, então o IP de quem acessa vem do
     * cabeçalho dele (behind_loadbalancer). RF-66: sem agendador preguiçoso, as tarefas rodam pelo cron da VM.
     */
    private function configurarProducao(OutputInterface $saida): void
    {
        $endereco = trim((string) getenv('CENTRO_ENDERECO'));
        if ($endereco === '' || str_contains($endereco, '/')) {
            throw new RuntimeException('Preencha CENTRO_ENDERECO com o IP ou o nome da VM, sem http://.');
        }
        $opcoes = new ArrayInput(['options' => [
            'force_ssl=2',
            'live_site=https://' . $endereco,
            'behind_loadbalancer=true',
        ]]);
        if ($this->aplicacao()->getCommand('config:set')->execute($opcoes, $saida) !== 0) {
            throw new RuntimeException('Falha ao gravar a configuração da produção.');
        }
        $agendador = $this->extensao(['type' => 'component', 'element' => 'com_scheduler']);
        $parametros = new Registry($agendador->params);
        $parametros->set('lazy_scheduler.enabled', 0);
        $agendador->params = $parametros->toString();
        $this->gravar($agendador);
    }
}
