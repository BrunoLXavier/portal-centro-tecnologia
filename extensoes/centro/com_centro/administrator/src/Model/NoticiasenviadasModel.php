<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Infra\Noticias\AtividadesExternas;
use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla as Enviadas;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Tela 31: notícias enviadas pelo site, por situação (Recebidas, Transformadas, Descartadas), da mais nova. */
final class NoticiasenviadasModel extends ListModel
{
    public const SITUACOES = [Enviadas::RECEBIDA, Enviadas::TRANSFORMADA, Enviadas::DESCARTADA];
    public const SOBRE = [NoticiaEnviada::SOBRE_PEDIDO, NoticiaEnviada::SOBRE_ATIVIDADE, NoticiaEnviada::SOBRE_OUTRO];

    public function situacao(): string
    {
        $pedida = Factory::getApplication()->getInput()->getCmd('situacao', Enviadas::RECEBIDA);

        return in_array($pedida, self::SITUACOES, true) ? $pedida : Enviadas::RECEBIDA;
    }

    /** RN-53: "Sobre o quê?", com o filtro da lista; vazio é todos. */
    public function sobre(): string
    {
        $pedido = Factory::getApplication()->getInput()->getCmd('sobre', '');

        return in_array($pedido, self::SOBRE, true) ? $pedido : '';
    }

    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();
        $situacao = $this->situacao();

        $sobre = $this->sobre();
        $consulta = $banco->getQuery(true)
            ->select(['n.id', 'n.titulo', 'n.nome', 'n.email', 'n.conta_id', 'n.foto', 'n.criada_em', 'n.artigo_id'])
            ->select(['n.sobre', 'k.title AS categoria', 'a.nome AS atividade', 'a.contatos', 'p.nome AS participacao'])
            ->from($banco->quoteName(Enviadas::TABELA, 'n'))
            ->join('LEFT', $banco->quoteName('#__categories', 'k'), 'k.id = n.categoria_id')
            ->join('LEFT', $banco->quoteName(AtividadesExternas::TABELA, 'a'), 'a.noticia_id = n.id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'p'), 'p.id = a.participacao_id')
            ->where('n.estado = :situacao')
            ->bind(':situacao', $situacao)
            ->order('n.criada_em DESC');
        if ($sobre !== '') {
            $consulta->where('n.sobre = :sobre')->bind(':sobre', $sobre);
        }

        return $consulta;
    }
}
