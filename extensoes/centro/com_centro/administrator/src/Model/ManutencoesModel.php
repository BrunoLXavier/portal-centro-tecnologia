<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;
use Firjan\Component\Centro\Administrator\Infra\Manutencao\RepositorioDeManutencaoJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * RF-14 (tela 8 do mockup da fase 2): pedidos de manutenção, com Urgente primeiro e, na mesma prioridade, o mais
 * antigo primeiro, como uma fila. O filtro de estado começa em "abertos" (recebido e em andamento).
 */
final class ManutencoesModel extends ListModel
{
    public const ABERTOS = 'abertos';
    public const TODOS = 'todos';

    /** @return array{estado: string, tipo: string, prioridade: string, unidade: int, busca: string} */
    public function filtros(): array
    {
        $entrada = Factory::getApplication()->getInput();
        $estado = $entrada->getCmd('estado', self::ABERTOS);
        $valido = $estado === self::TODOS || EstadoManutencao::tryFrom($estado) !== null;

        return [
            'estado' => $valido ? $estado : self::ABERTOS,
            'tipo' => TipoDeServico::tryFrom($entrada->getCmd('tipo', ''))->value ?? '',
            'prioridade' => Prioridade::tryFrom($entrada->getCmd('prioridade', ''))->value ?? '',
            'unidade' => max(0, $entrada->getInt('unidade', 0)),
            'busca' => trim($entrada->getString('busca', '')),
        ];
    }

    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();
        $filtros = $this->filtros();
        $consulta = $banco->getQuery(true)
            ->select(['m.id', 'm.nome', 'm.tipo', 'm.descricao', 'm.prioridade', 'm.estado', 'm.criado_em'])
            ->select(['m.aberto_em', 'COALESCE(u.nome, m.unidade_nome) AS unidade'])
            ->from($banco->quoteName(RepositorioDeManutencaoJoomla::TABELA, 'm'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = m.unidade_id')
            ->order("FIELD(m.prioridade, 'urgente', 'alta', 'media', 'baixa')")
            ->order('m.criado_em ASC');
        if ($filtros['estado'] === self::ABERTOS) {
            $consulta->whereIn('m.estado', [EstadoManutencao::Recebido->value, EstadoManutencao::EmAndamento->value]);
        } elseif ($filtros['estado'] !== self::TODOS) {
            $consulta->where('m.estado = :estado')->bind(':estado', $filtros['estado']);
        }
        foreach (['tipo', 'prioridade'] as $campo) {
            if ($filtros[$campo] !== '') {
                $consulta->where("m.{$campo} = :{$campo}")->bind(":{$campo}", $filtros[$campo]);
            }
        }
        if ($filtros['unidade'] > 0) {
            $consulta->where('m.unidade_id = :unidade')->bind(':unidade', $filtros['unidade'], ParameterType::INTEGER);
        }
        if ($filtros['busca'] !== '') {
            $termo = '%' . $filtros['busca'] . '%';
            $consulta->where('(m.descricao LIKE :busca OR m.nome LIKE :busca2 OR m.equipamento LIKE :busca3)')
                ->bind(':busca', $termo)
                ->bind(':busca2', $termo)
                ->bind(':busca3', $termo);
        }

        return $consulta;
    }
}
