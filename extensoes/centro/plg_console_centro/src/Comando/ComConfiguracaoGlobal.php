<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\Component\Config\Administrator\Model\ApplicationModel;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Grava o configuration.php numa vez só, pelo modelo da Configuração global. O config:set não serve: corta o valor no
 * segundo "=" (a senha do SMTP, RF-64), recusa chave que o arquivo ainda não tem (behind_loadbalancer, RF-65) e, rodado
 * duas vezes no mesmo processo, a segunda gravação parte do JConfig já carregado e desfaz a primeira.
 */
trait ComConfiguracaoGlobal
{
    /** @param array<string, bool|int|string> $opcoes */
    private function gravarConfiguracao(array $opcoes): void
    {
        $componente = $this->aplicacao()->bootComponent('com_config');
        if (!$componente instanceof MVCFactoryServiceInterface) {
            throw new RuntimeException('com_config não tem fábrica de modelos.');
        }
        $modelo = $componente->getMVCFactory()
            ->createModel('Application', 'Administrator', ['ignore_request' => true]);
        if (!$modelo instanceof ApplicationModel) {
            throw new RuntimeException('Modelo da Configuração global não encontrado.');
        }
        // O JConfig vem do configuration.php do site, fora do que o phpstan lê; por isso o nome da classe em variável.
        $classe = 'JConfig';
        $atual = (new Registry(new $classe()))->toArray(); // @phpstan-ignore class.notFound
        // A mensagem não repete os valores: a senha do SMTP nunca vai para a saída nem para log.
        if (!$modelo->save([...$atual, ...$opcoes])) {
            throw new RuntimeException('Falha ao gravar a configuração global.');
        }
    }
}
