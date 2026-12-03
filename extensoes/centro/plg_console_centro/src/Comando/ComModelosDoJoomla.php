<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Application\ConsoleApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\User\UserFactoryInterface;
use RuntimeException;

\defined('_JEXEC') or die;

/** Grava pelos modelos do painel, com as mesmas regras e eventos de quem salva pela tela. */
trait ComModelosDoJoomla
{
    private const GRUPO_SUPERUSUARIOS = 8;

    abstract public function getApplication(): \Joomla\Console\Application;

    private function aplicacao(): ConsoleApplication
    {
        $aplicacao = $this->getApplication();
        if (!$aplicacao instanceof ConsoleApplication) {
            throw new RuntimeException('Rode pelo cli/joomla.php.');
        }

        return $aplicacao;
    }

    /** Os modelos conferem permissões; no console a identidade nasce vazia. */
    private function entrarComoSuperusuario(): void
    {
        $ids = Access::getUsersByGroup(self::GRUPO_SUPERUSUARIOS);
        if ($ids === []) {
            throw new RuntimeException('O site não tem superusuário.');
        }
        $usuarios = Factory::getContainer()->get(UserFactoryInterface::class);
        $this->aplicacao()->loadIdentity($usuarios->loadUserById((int) min($ids)));
    }

    private function modelo(string $componente, string $nome): AdminModel
    {
        $componenteBootado = $this->aplicacao()->bootComponent($componente);
        if (!$componenteBootado instanceof MVCFactoryServiceInterface) {
            throw new RuntimeException("{$componente} não tem fábrica de modelos.");
        }
        $modelo = $componenteBootado->getMVCFactory()
            ->createModel($nome, 'Administrator', ['ignore_request' => true]);
        if (!$modelo instanceof AdminModel) {
            throw new RuntimeException("Modelo {$nome} não encontrado em {$componente}.");
        }

        return $modelo;
    }

    /**
     * Cria o registro, ou atualiza o que casa com a chave; devolve o ID.
     *
     * @param array<string, mixed> $chave
     * @param array<string, mixed> $dados
     */
    private function garantir(AdminModel $modelo, array $chave, array $dados): int
    {
        $tabela = $modelo->getTable();
        $dados['id'] = $tabela->load($chave) ? (int) $tabela->get('id') : 0;
        if (!$modelo->save($dados)) {
            throw new RuntimeException("Falha ao gravar {$modelo->getName()}: " . $modelo->getError());
        }

        return (int) $modelo->getState($modelo->getName() . '.id');
    }
}
