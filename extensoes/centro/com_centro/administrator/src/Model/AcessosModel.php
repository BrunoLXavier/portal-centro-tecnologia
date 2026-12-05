<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Acesso\RepositorioDeAcessosJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * RF-55 (tela 9 do mockup da fase 3): pedidos de acesso, do mais novo ao mais antigo. O filtro de estado começa em
 * "abertos"; a busca acha pelo nome, pelo crachá ou, com um CPF válido, pelo resumo guardado à parte (ADR 0007).
 */
final class AcessosModel extends ListModel
{
    public const ABERTOS = 'abertos';
    public const TODOS = 'todos';

    /** @return array{estado: string, area: int, contratacao: int, busca: string} */
    public function filtros(): array
    {
        $entrada = Factory::getApplication()->getInput();
        $estado = $entrada->getCmd('estado', self::ABERTOS);
        $valido = $estado === self::TODOS || EstadoAcesso::tryFrom($estado) !== null;

        return [
            'estado' => $valido ? $estado : self::ABERTOS,
            'area' => max(0, $entrada->getInt('area', 0)),
            'contratacao' => max(0, $entrada->getInt('contratacao', 0)),
            'busca' => trim($entrada->getString('busca', '')),
        ];
    }

    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();
        $filtros = $this->filtros();
        $consulta = $banco->getQuery(true)
            ->select(['a.id', 'a.nome', 'a.recebe_nome', 'a.cpf_finais', 'a.cracha', 'a.estado', 'a.criado_em'])
            ->select(['a.aberto_em', 'c.nome AS contratacao', 'r.nome AS area'])
            ->from($banco->quoteName(RepositorioDeAcessosJoomla::TABELA, 'a'))
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'c'), 'c.id = a.contratacao_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'r'), 'r.id = a.area_restrita_id')
            ->order(['a.criado_em DESC', 'a.id DESC']);
        if ($filtros['estado'] === self::ABERTOS) {
            $consulta->whereIn('a.estado', [EstadoAcesso::Recebido->value, EstadoAcesso::EmAndamento->value]);
        } elseif ($filtros['estado'] !== self::TODOS) {
            $consulta->where('a.estado = :estado')->bind(':estado', $filtros['estado']);
        }
        foreach (['area' => 'a.area_restrita_id', 'contratacao' => 'a.contratacao_id'] as $filtro => $coluna) {
            if ($filtros[$filtro] > 0) {
                $consulta->where("{$coluna} = :{$filtro}")
                    ->bind(":{$filtro}", $filtros[$filtro], ParameterType::INTEGER);
            }
        }
        if ($filtros['busca'] !== '') {
            $this->buscar($consulta, $filtros['busca']);
        }

        return $consulta;
    }

    private function buscar(QueryInterface $consulta, string $busca): void
    {
        $cpf = Cpf::deTexto($busca);
        $cifra = CentroComponent::instancia()->acesso()->guarda()->cifra;
        if ($cpf !== null && $cifra->disponivel()) {
            $resumo = $cifra->resumo($cpf->digitos());
            $consulta->where('a.cpf_resumo = :resumo')->bind(':resumo', $resumo);

            return;
        }
        $termo = '%' . $busca . '%';
        $consulta->where('(a.recebe_nome LIKE :busca OR a.nome LIKE :busca2 OR a.cracha LIKE :busca3)')
            ->bind(':busca', $termo)
            ->bind(':busca2', $termo)
            ->bind(':busca3', $termo);
    }
}
