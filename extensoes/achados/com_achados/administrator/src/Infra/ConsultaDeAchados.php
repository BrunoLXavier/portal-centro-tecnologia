<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Infra;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Leituras para as telas (14 a 17) e para o botão: detalhe do chamado e atividade não lida. Novidade, para uma
 * pessoa, é comentário ou mudança de estado feitos por outra pessoa depois da última vez que ela abriu o chamado
 * (RN-ACH-10).
 */
final class ConsultaDeAchados
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function achado(int $id): ?object
    {
        $consulta = $this->banco->getQuery(true)
            ->select('a.*')
            ->select(['u.name AS autor_nome'])
            ->from($this->banco->quoteName('#__achados', 'a'))
            ->join('LEFT', $this->banco->quoteName('#__users', 'u'), 'u.id = a.autor_id')
            ->where('a.id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $this->banco->setQuery($consulta)->loadObject();
    }

    /** @return list<object> */
    public function marcacoes(int $achado): array
    {
        return $this->linhas('#__achados_marcacoes', $achado, 'numero');
    }

    /** @return list<object> com autor_nome */
    public function historico(int $achado): array
    {
        return $this->linhasComAutor('#__achados_historico', $achado);
    }

    /** @return list<object> com autor_nome */
    public function comentarios(int $achado): array
    {
        return $this->linhasComAutor('#__achados_comentarios', $achado);
    }

    public function marcarLido(int $achado, int $usuario, string $agoraUtc): void
    {
        $consulta = 'REPLACE INTO ' . $this->banco->quoteName('#__achados_leituras')
            . ' (achado_id, usuario_id, lido_em) VALUES (' . $achado . ', ' . $usuario . ', '
            . $this->banco->quote($agoraUtc) . ')';
        $this->banco->setQuery($consulta)->execute();
    }

    /** Respostas novas nos chamados da própria pessoa: o número do botão (RN-ACH-10). */
    public function respostasNovas(int $usuario): int
    {
        $consulta = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from('(' . $this->atividade() . ') AS t')
            ->join('INNER', $this->banco->quoteName('#__achados', 'a'), 'a.id = t.achado_id')
            ->join(
                'LEFT',
                $this->banco->quoteName('#__achados_leituras', 'l'),
                'l.achado_id = a.id AND l.usuario_id = :leitor'
            )
            ->where('a.autor_id = :autor')
            ->where('t.autor_id <> :outro')
            ->where('(l.lido_em IS NULL OR t.quando > l.lido_em)')
            ->bind([':leitor', ':autor', ':outro'], $usuario, ParameterType::INTEGER);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }

    /**
     * IDs dos chamados com atividade de outra pessoa que o usuário ainda não leu.
     *
     * @param list<int> $achados
     * @return list<int>
     */
    public function naoLidos(array $achados, int $usuario): array
    {
        if ($achados === []) {
            return [];
        }
        $consulta = $this->banco->getQuery(true)
            ->select('DISTINCT t.achado_id')
            ->from('(' . $this->atividade() . ') AS t')
            ->join(
                'LEFT',
                $this->banco->quoteName('#__achados_leituras', 'l'),
                'l.achado_id = t.achado_id AND l.usuario_id = :leitor'
            )
            ->whereIn('t.achado_id', $achados)
            ->where('t.autor_id <> :outro')
            ->where('(l.lido_em IS NULL OR t.quando > l.lido_em)')
            ->bind([':leitor', ':outro'], $usuario, ParameterType::INTEGER);

        return array_map('intval', $this->banco->setQuery($consulta)->loadColumn());
    }

    /** Toda atividade de um chamado: mudanças de estado (inclusive o registro) e comentários. */
    private function atividade(): string
    {
        return 'SELECT achado_id, autor_id, quando FROM ' . $this->banco->quoteName('#__achados_historico')
            . ' UNION ALL SELECT achado_id, autor_id, quando FROM ' . $this->banco->quoteName('#__achados_comentarios');
    }

    /** @return list<object> */
    private function linhas(string $tabela, int $achado, string $ordem): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName($tabela))
            ->where('achado_id = :achado')
            ->bind(':achado', $achado, ParameterType::INTEGER)
            ->order($ordem);

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    /** @return list<object> */
    private function linhasComAutor(string $tabela, int $achado): array
    {
        $consulta = $this->comAutor($tabela)
            ->where('t.achado_id = :achado')
            ->bind(':achado', $achado, ParameterType::INTEGER)
            ->order(['t.quando', 't.id']);

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    private function comAutor(string $tabela): QueryInterface
    {
        return $this->banco->getQuery(true)
            ->select(['t.*', 'u.name AS autor_nome'])
            ->from($this->banco->quoteName($tabela, 't'))
            ->join('LEFT', $this->banco->quoteName('#__users', 'u'), 'u.id = t.autor_id');
    }
}
