<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Tela 8 (RF-50): as visitas que a conta pediu pelo site e as pautas que enviou, com estado e motivo. */
final class MeusenviosModel extends BaseDatabaseModel
{
    /** @return list<object> */
    public function visitas(int $contaId): array
    {
        $banco = $this->getDatabase();
        $origem = OrigemVisita::Site->value;
        $consulta = $banco->getQuery(true)
            ->select(['v.id', 'v.data', 'v.inicio', 'v.fim', 'v.estado', 's.nome AS sala', 's.complemento AS andar'])
            ->select(['COALESCE(o.nome, v.organizacao_texto) AS organizacao', 'm.nome AS motivo'])
            ->from($banco->quoteName(RepositorioDeVisitasJoomla::TABELA, 'v'))
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = v.organizacao_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'm'), 'm.id = v.motivo_id')
            // A administração também grava "registrado por" no que registra; aqui entra só o que a conta pediu.
            ->where('v.registrado_por = :conta')
            ->where('v.origem = :origem')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->bind(':origem', $origem)
            ->order(['v.data DESC', 'v.inicio DESC', 'v.id DESC']);

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }

    /**
     * Pautas da conta na árvore de Notícias, com o estágio do fluxo e, na não publicada, o motivo (RN-32).
     *
     * @return list<object>
     */
    public function pautas(int $contaId): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['c.id', 'c.title', 'c.created', 'c.publish_up', 'c.state'])
            ->select(['e.title AS estagio', 'o.nome AS motivo'])
            ->from($banco->quoteName('#__content', 'c'))
            ->join('INNER', $banco->quoteName('#__categories', 'k'), 'k.id = c.catid')
            ->join(
                'INNER',
                $banco->quoteName('#__workflow_associations', 'a'),
                "a.item_id = c.id AND a.extension = 'com_content.article'"
            )
            ->join('INNER', $banco->quoteName('#__workflow_stages', 'e'), 'e.id = a.stage_id')
            ->join(
                'LEFT',
                $banco->quoteName('#__fields', 'f'),
                "f.context = 'com_content.article' AND f.name = 'motivo-nao-publicacao'"
            )
            ->join(
                'LEFT',
                $banco->quoteName('#__fields_values', 'v'),
                'v.field_id = f.id AND v.item_id = c.id'
            )
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = v.value')
            ->where('c.created_by = :conta')
            ->where("(k.path = 'noticias' OR k.path LIKE 'noticias/%')")
            ->where('c.state IN (0, 1)')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->order(['c.created DESC', 'c.id DESC']);

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }
}
