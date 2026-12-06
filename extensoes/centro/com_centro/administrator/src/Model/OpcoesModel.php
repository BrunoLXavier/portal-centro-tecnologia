<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** Tela 11: as opções da lista escolhida, com os usos de cada uma (RF-01), e a coluna de listas (RN-164). */
final class OpcoesModel extends BaseDatabaseModel
{
    /** A lista escolhida fica na sessão, para voltar a ela depois de salvar, ativar ou ordenar. */
    public function lista(): Lista
    {
        $aplicacao = Factory::getApplication();
        $valor = $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserStateFromRequest('com_centro.opcoes.lista', 'lista', 'Salas')
            : null;

        return Lista::tryFrom((string) $valor) ?? Lista::Salas;
    }

    /** @return list<array{opcao: Opcao, usos: int}> */
    public function linhas(): array
    {
        $repositorio = CentroComponent::instancia()->repositorioDeOpcoes();
        $linhas = [];
        foreach ($repositorio->todas($this->lista()) as $opcao) {
            $linhas[] = ['opcao' => $opcao, 'usos' => $repositorio->usos((int) $opcao->id)];
        }

        return $linhas;
    }

    /** @return array<string, int> quantas opções cada lista tem, pelo valor da lista (RN-164) */
    public function contagens(): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['lista', 'COUNT(*) AS quantas'])
            ->from($banco->quoteName('#__centro_opcoes'))
            ->group('lista');

        return array_map('intval', $banco->setQuery($consulta)->loadAssocList('lista', 'quantas'));
    }

    /** @return array<string, int> quantas sugestões esperam em cada lista, pelo valor da lista (RN-164) */
    public function sugestoesPorLista(): array
    {
        $porLista = [];
        foreach (CentroComponent::instancia()->repositorioDeOpcoes()->sugestoesPendentes() as $sugestao) {
            $porLista[$sugestao->lista->value] = ($porLista[$sugestao->lista->value] ?? 0) + 1;
        }

        return $porLista;
    }

    /** @return list<Sugestao> */
    public function sugestoesDaLista(): array
    {
        $lista = $this->lista();

        return array_values(array_filter(
            CentroComponent::instancia()->repositorioDeOpcoes()->sugestoesPendentes(),
            static fn (Sugestao $sugestao): bool => $sugestao->lista === $lista
        ));
    }
}
