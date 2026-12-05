<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Tela 8 (RF-50): as visitas que a conta pediu pelo site e as notícias que enviou, com estado e motivo. Cada lista
 * aceita busca por texto e traz um item a mais que o limite, para a tela saber se mostra "Ver mais" (RF-53).
 */
final class MeusenviosModel extends BaseDatabaseModel
{
    /** @return list<object> */
    public function visitas(int $contaId, string $busca, int $limite, string $natureza = 'visita'): array
    {
        $banco = $this->getDatabase();
        $origem = OrigemVisita::Site->value;
        $consulta = $banco->getQuery(true)
            ->select(['v.id', 'v.natureza', 'v.evento_nome', 'v.inicio_em', 'v.fim_em', 'v.estado'])
            ->select(['s.nome AS sala', 's.complemento AS andar'])
            ->select([OrganizacoesDaVisita::nomesEmSql($banco, 'v') . ' AS organizacao', 'm.nome AS motivo'])
            // RN-100: quantos visitantes o pedido tem, para o "Corrigir visitantes" de Minhas visitas e Meus eventos.
            ->select('(SELECT COUNT(*) FROM ' . $banco->quoteName('#__centro_visitantes', 'x')
                . ' WHERE x.visita_id = v.id) AS visitantes')
            ->from($banco->quoteName(RepositorioDeVisitasJoomla::TABELA, 'v'))
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'm'), 'm.id = v.motivo_id')
            // A administração também grava "registrado por" no que registra; aqui entra só o que a conta pediu.
            ->where('v.registrado_por = :conta')
            ->where('v.origem = :origem')
            // RN-96 (achado 92): Minhas visitas e Meus eventos são páginas separadas.
            ->where('v.natureza = :natureza')
            ->bind(':natureza', $natureza)
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->bind(':origem', $origem)
            ->order(['v.inicio_em DESC', 'v.id DESC']);
        if ($busca !== '') {
            $termo = '%' . $banco->escape($busca, true) . '%';
            $nomes = OrganizacoesDaVisita::nomesEmSql($banco, 'v');
            $consulta->where('(' . $nomes . ' LIKE :termo OR s.nome LIKE :termo3)')
                ->bind(':termo', $termo)
                ->bind(':termo3', $termo);
        }

        return array_values($banco->setQuery($consulta, 0, $limite + 1)->loadObjectList());
    }

    /**
     * Notícias enviadas pela conta na árvore de Notícias, com o estágio do fluxo e, na não publicada, o motivo
     * (RN-32). A busca procura no título e no texto.
     *
     * @return list<object>
     */
    public function pautas(int $contaId, string $busca, int $limite): array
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
        if ($busca !== '') {
            $termo = '%' . $banco->escape($busca, true) . '%';
            $consulta->where('(c.title LIKE :termo OR c.introtext LIKE :termo2)')
                ->bind(':termo', $termo)
                ->bind(':termo2', $termo);
        }
        $artigos = $banco->setQuery($consulta, 0, $limite + 1)->loadObjectList();
        $todas = array_merge($artigos, $this->enviadas($contaId, $busca, $limite));
        usort($todas, static fn (object $a, object $b): int => strcmp((string) $b->created, (string) $a->created));

        return array_slice($todas, 0, $limite + 1);
    }

    /**
     * RN-39: o que a conta enviou e ainda não virou notícia: "Recebida" ou, se descartada, "Não publicada" com o
     * motivo. As transformadas já aparecem como artigo.
     *
     * @return list<object>
     */
    private function enviadas(int $contaId, string $busca, int $limite): array
    {
        $banco = $this->getDatabase();
        $descartada = RepositorioDeNoticiasEnviadasJoomla::DESCARTADA;
        $consulta = $banco->getQuery(true)
            ->select(['n.id', 'n.titulo AS title', 'n.criada_em AS created', 'NULL AS publish_up', '0 AS state'])
            ->select(['n.estado', 'o.nome AS motivo'])
            ->from($banco->quoteName(RepositorioDeNoticiasEnviadasJoomla::TABELA, 'n'))
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = n.motivo_id')
            ->where('n.conta_id = :conta')
            ->whereIn('n.estado', [RepositorioDeNoticiasEnviadasJoomla::RECEBIDA, $descartada], ParameterType::STRING)
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->order('n.criada_em DESC');
        if ($busca !== '') {
            $termo = '%' . $banco->escape($busca, true) . '%';
            $consulta->where('(n.titulo LIKE :termo OR n.texto LIKE :termo2)')
                ->bind(':termo', $termo)
                ->bind(':termo2', $termo);
        }
        $linhas = $banco->setQuery($consulta, 0, $limite + 1)->loadObjectList();
        foreach ($linhas as $linha) {
            $chave = $linha->estado === $descartada ? 'NAO_PUBLICADA' : 'RECEBIDA';
            $linha->estagio = Text::_('COM_CENTRO_MEUS_ENVIOS_' . $chave);
        }

        return array_values($linhas);
    }
}
