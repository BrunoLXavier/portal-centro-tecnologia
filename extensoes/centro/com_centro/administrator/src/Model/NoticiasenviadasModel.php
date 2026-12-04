<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla as Enviadas;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Tela 31: notícias enviadas pelo site, por situação (Recebidas, Transformadas, Descartadas), da mais nova. */
final class NoticiasenviadasModel extends ListModel
{
    public const SITUACOES = [Enviadas::RECEBIDA, Enviadas::TRANSFORMADA, Enviadas::DESCARTADA];

    public function situacao(): string
    {
        $pedida = Factory::getApplication()->getInput()->getCmd('situacao', Enviadas::RECEBIDA);

        return in_array($pedida, self::SITUACOES, true) ? $pedida : Enviadas::RECEBIDA;
    }

    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();
        $situacao = $this->situacao();

        return $banco->getQuery(true)
            ->select(['n.id', 'n.titulo', 'n.nome', 'n.email', 'n.conta_id', 'n.foto', 'n.criada_em', 'n.artigo_id'])
            ->select('k.title AS categoria')
            ->from($banco->quoteName(Enviadas::TABELA, 'n'))
            ->join('LEFT', $banco->quoteName('#__categories', 'k'), 'k.id = n.categoria_id')
            ->where('n.estado = :situacao')
            ->bind(':situacao', $situacao)
            ->order('n.criada_em DESC');
    }
}
