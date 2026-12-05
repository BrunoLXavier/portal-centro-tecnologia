<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\RepositorioDeAdministrativosJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * RF-60 (tela 9 do mockup da fase 5): pedidos administrativos, do mais novo ao mais antigo. O filtro de estado começa
 * em "abertos" (recebido, em andamento e aguardando correção); a busca acha pelo número, pelo nome ou pelo e-mail.
 */
final class AdministrativosModel extends ListModel
{
    public const ABERTOS = 'abertos';
    public const TODOS = 'todos';

    /** @return array{estado: string, tipo: string, plataforma: int, busca: string} */
    public function filtros(): array
    {
        $entrada = Factory::getApplication()->getInput();
        $estado = $entrada->getCmd('estado', self::ABERTOS);
        $valido = $estado === self::TODOS || EstadoAdministrativo::tryFrom($estado) !== null;
        $tipo = $entrada->getCmd('tipo', '');

        return [
            'estado' => $valido ? $estado : self::ABERTOS,
            'tipo' => TipoAdministrativo::tryFrom($tipo) === null ? '' : $tipo,
            'plataforma' => max(0, $entrada->getInt('plataforma', 0)),
            'busca' => trim($entrada->getString('busca', '')),
        ];
    }

    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();
        $filtros = $this->filtros();
        $consulta = $banco->getQuery(true)
            ->select(['a.id', 'a.nome', 'a.tipo', 'a.estado', 'a.criado_em', 'a.aberto_em', 'p.nome AS plataforma'])
            ->from($banco->quoteName(RepositorioDeAdministrativosJoomla::TABELA, 'a'))
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'p'), 'p.id = a.plataforma_id')
            ->order(['a.criado_em DESC', 'a.id DESC']);
        if ($filtros['estado'] === self::ABERTOS) {
            $abertos = array_filter(
                EstadoAdministrativo::cases(),
                static fn (EstadoAdministrativo $estado): bool => $estado->aberto()
            );
            $consulta->whereIn(
                'a.estado',
                array_map(static fn (EstadoAdministrativo $estado): string => $estado->value, $abertos),
                ParameterType::STRING
            );
        } elseif ($filtros['estado'] !== self::TODOS) {
            $consulta->where('a.estado = :estado')->bind(':estado', $filtros['estado']);
        }
        if ($filtros['tipo'] !== '') {
            $consulta->where('a.tipo = :tipo')->bind(':tipo', $filtros['tipo']);
        }
        if ($filtros['plataforma'] > 0) {
            $consulta->where('a.plataforma_id = :plataforma')
                ->bind(':plataforma', $filtros['plataforma'], ParameterType::INTEGER);
        }
        if ($filtros['busca'] !== '') {
            $termo = '%' . $filtros['busca'] . '%';
            $numero = (int) ltrim($filtros['busca'], '#');
            $consulta->where('(a.id = :numero OR a.nome LIKE :busca OR a.email LIKE :busca2)')
                ->bind(':numero', $numero, ParameterType::INTEGER)
                ->bind(':busca', $termo)
                ->bind(':busca2', $termo);
        }

        return $consulta;
    }
}
