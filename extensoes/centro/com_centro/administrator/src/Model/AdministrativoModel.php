<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Administrativo\RepositorioDeAdministrativosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** RF-60 (tela 10 do mockup da fase 5): um pedido administrativo, só leitura; o estado muda pelo controlador. */
final class AdministrativoModel extends BaseDatabaseModel
{
    /** O pedido com os nomes da unidade, do cargo e da plataforma dos pedidos de antes (RN-134), ou nulo. */
    public function item(int $numero): ?object
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['a.*', 'COALESCE(u.nome, a.unidade_nome) AS unidade', 'c.nome AS cargo', 'p.nome AS plataforma'])
            ->from($banco->quoteName(RepositorioDeAdministrativosJoomla::TABELA, 'a'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = a.unidade_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'c'), 'c.id = a.cargo_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'p'), 'p.id = a.plataforma_id')
            ->where('a.id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $item = $banco->setQuery($consulta)->loadObject();

        return is_object($item) ? $item : null;
    }

    /** RF-60: o pedido sai do destaque de novo quando alguém o abre pela primeira vez (e volta ao corrigir). */
    /**
     * RN-168: cada correção enviada pelo "Enviar o que falta", com o comentário, para a linha do tempo.
     *
     * @return list<object>
     */
    public function correcoes(int $numero): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['rodada', 'comentario', 'criado_em'])
            ->from($banco->quoteName(RepositorioDeAdministrativosJoomla::CORRECOES))
            ->where('administrativo_id = :id')
            ->order(['criado_em ASC', 'id ASC'])
            ->bind(':id', $numero, ParameterType::INTEGER);

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }

    public function marcarAberto(int $numero): void
    {
        $banco = $this->getDatabase();
        $agora = Factory::getDate()->toSql();
        $consulta = $banco->getQuery(true)
            ->update($banco->quoteName(RepositorioDeAdministrativosJoomla::TABELA))
            ->set('aberto_em = :agora')
            ->where('id = :id')
            ->where('aberto_em IS NULL')
            ->bind(':agora', $agora)
            ->bind(':id', $numero, ParameterType::INTEGER);
        $banco->setQuery($consulta)->execute();
    }
}
