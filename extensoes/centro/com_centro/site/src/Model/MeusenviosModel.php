<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Tela 8 (RF-50), parte das visitas: as que a conta pediu pelo site, com estado e motivo. */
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
}
