<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/**
 * Unidades e equipes (RN-165): cada unidade com os gestores ligados só a ela e as coordenações, cada coordenação com
 * os seus gestores e o número de centros de custo. As coordenações sem unidade ficam num grupo à parte, no fim.
 */
final class EquipesModel extends BaseDatabaseModel
{
    /**
     * @return list<array{unidade: ?object, gestores: list<object>, coordenacoes: list<object>}> na ordem das unidades
     */
    public function arvore(): array
    {
        $gestores = $this->gestores();
        $dasCoordenacoes = $this->gestoresDasCoordenacoes();
        $coordenacoesPorUnidade = [];
        foreach ($this->coordenacoes() as $coordenacao) {
            $ids = $dasCoordenacoes[(int) $coordenacao->id] ?? [];
            $coordenacao->gestores = array_values(array_intersect_key($gestores, array_flip($ids)));
            $coordenacoesPorUnidade[(int) $coordenacao->unidade_id][] = $coordenacao;
        }
        $comCoordenacao = array_flip(array_merge([], ...array_values($dasCoordenacoes)));
        $soDaUnidade = [];
        foreach ($gestores as $id => $gestor) {
            if (!isset($comCoordenacao[$id])) {
                $soDaUnidade[(int) $gestor->unidade_id][] = $gestor;
            }
        }
        $arvore = [];
        foreach ($this->unidades() as $unidade) {
            $id = (int) $unidade->id;
            $arvore[] = [
                'unidade' => $unidade,
                'gestores' => $soDaUnidade[$id] ?? [],
                'coordenacoes' => $coordenacoesPorUnidade[$id] ?? [],
            ];
        }
        if (isset($coordenacoesPorUnidade[0])) {
            $arvore[] = ['unidade' => null, 'gestores' => [], 'coordenacoes' => $coordenacoesPorUnidade[0]];
        }

        return $arvore;
    }

    /** @return list<object> */
    private function unidades(): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['id', 'nome', 'tipo', 'publicada', 'ordem'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::UNIDADES))
            ->order(['ordem ASC', 'id ASC']);

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }

    /** @return list<object> com o número de centros de custo, na ordem da coordenação */
    private function coordenacoes(): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['k.id', 'k.nome', 'COALESCE(k.unidade_id, 0) AS unidade_id'])
            ->select('(SELECT COUNT(*) FROM ' . $banco->quoteName(RepositorioDoPredioJoomla::LIGACOES)
                . ' l WHERE l.coordenacao_id = k.id) AS centros')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENACOES, 'k'))
            ->order(['k.ordem ASC', 'k.nome ASC']);

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }

    /** @return array<int, object> por id, na ordem dos gestores */
    private function gestores(): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['id', 'nome', 'cargo', 'email', 'unidade_id'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES))
            ->order(['ordem ASC', 'nome ASC']);

        return $banco->setQuery($consulta)->loadObjectList('id');
    }

    /** @return array<int, list<int>> os ids dos gestores, por id da coordenação */
    private function gestoresDasCoordenacoes(): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['coordenacao_id', 'coordenador_id'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES));
        $porCoordenacao = [];
        foreach ($banco->setQuery($consulta)->loadObjectList() as $linha) {
            $porCoordenacao[(int) $linha->coordenacao_id][] = (int) $linha->coordenador_id;
        }

        return $porCoordenacao;
    }
}
