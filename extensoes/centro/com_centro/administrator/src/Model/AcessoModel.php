<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Acesso\RepositorioDeAcessosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** RF-55 (telas 10 e 11 do mockup da fase 3): um pedido de acesso, só leitura; o estado muda pelo controlador. */
final class AcessoModel extends BaseDatabaseModel
{
    /** O pedido com os nomes da unidade, do cargo, da contratação e da área restrita, ou nulo. */
    public function item(int $numero): ?object
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['a.*', 'COALESCE(u.nome, a.unidade_nome) AS unidade', 'c.nome AS cargo'])
            ->select(['t.nome AS contratacao', 'r.nome AS area'])
            ->from($banco->quoteName(RepositorioDeAcessosJoomla::TABELA, 'a'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = a.unidade_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'c'), 'c.id = a.cargo_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 't'), 't.id = a.contratacao_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'r'), 'r.id = a.area_restrita_id')
            ->where('a.id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $item = $banco->setQuery($consulta)->loadObject();

        return is_object($item) ? $item : null;
    }

    /** @return array<string, list<string>> os nomes marcados em Hub+ e em áreas comuns, pela lista */
    public function escolhas(int $numero): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['o.lista', 'o.nome'])
            ->from($banco->quoteName(RepositorioDeAcessosJoomla::ESCOLHAS, 'e'))
            ->join('INNER', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = e.opcao_id')
            ->where('e.acesso_id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER)
            ->order('o.ordem');
        $escolhas = [];
        foreach ($banco->setQuery($consulta)->loadObjectList() as $linha) {
            $escolhas[(string) $linha->lista][] = (string) $linha->nome;
        }

        return $escolhas;
    }

    /** RF-55: o pedido sai do destaque de novo quando alguém o abre pela primeira vez. */
    public function marcarAberto(int $numero): void
    {
        $banco = $this->getDatabase();
        $agora = Factory::getDate()->toSql();
        $consulta = $banco->getQuery(true)
            ->update($banco->quoteName(RepositorioDeAcessosJoomla::TABELA))
            ->set('aberto_em = :agora')
            ->where('id = :id')
            ->where('aberto_em IS NULL')
            ->bind(':agora', $agora)
            ->bind(':id', $numero, ParameterType::INTEGER);
        $banco->setQuery($consulta)->execute();
    }
}
