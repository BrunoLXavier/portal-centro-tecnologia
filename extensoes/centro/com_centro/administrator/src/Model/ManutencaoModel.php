<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Manutencao\RepositorioDeManutencaoJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** RF-14 (tela 9 do mockup da fase 2): um pedido de manutenção, só leitura; o estado muda pelo controlador. */
final class ManutencaoModel extends BaseDatabaseModel
{
    /** O pedido com os nomes da unidade e do cargo, ou nulo. */
    public function item(int $numero): ?object
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['m.*', 'COALESCE(u.nome, m.unidade_nome) AS unidade', 'c.nome AS cargo'])
            ->from($banco->quoteName(RepositorioDeManutencaoJoomla::TABELA, 'm'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = m.unidade_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'c'), 'c.id = m.cargo_id')
            ->where('m.id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $item = $banco->setQuery($consulta)->loadObject();

        return is_object($item) ? $item : null;
    }

    /** RF-14: o pedido sai do destaque de novo quando alguém o abre pela primeira vez. */
    public function marcarAberto(int $numero): void
    {
        $banco = $this->getDatabase();
        $agora = Factory::getDate()->toSql();
        $consulta = $banco->getQuery(true)
            ->update($banco->quoteName(RepositorioDeManutencaoJoomla::TABELA))
            ->set('aberto_em = :agora')
            ->where('id = :id')
            ->where('aberto_em IS NULL')
            ->bind(':agora', $agora)
            ->bind(':id', $numero, ParameterType::INTEGER);
        $banco->setQuery($consulta)->execute();
    }
}
