<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * RN-199 e RN-200: os dias de cada visita, em #__centro_visitas_dias, cada um com início e fim no relógio de parede.
 * inicio_em e fim_em da visita continuam o começo do primeiro dia e o fim do último, para listas e filtros.
 */
final class DiasDaVisita
{
    public const TABELA = '#__centro_visitas_dias';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /** Subconsulta com os dias da visita do apelido dado, "início|fim" separados por vírgula, em ordem. */
    public static function emSql(DatabaseInterface $banco, string $visita): string
    {
        return '(SELECT GROUP_CONCAT(CONCAT(vd.inicio_em, ' . $banco->quote('|') . ', vd.fim_em) ORDER BY vd.ordem'
            . ' SEPARATOR ' . $banco->quote(',') . ') FROM ' . $banco->quoteName(self::TABELA, 'vd')
            . ' WHERE vd.visita_id = ' . $visita . '.id)';
    }

    /**
     * RN-200: a visita tem um dia que toca o período entre os dois parâmetros nomeados (relógio de parede).
     */
    public static function tocaEmSql(DatabaseInterface $banco, string $visita, string $de, string $ate): string
    {
        return 'EXISTS (SELECT 1 FROM ' . $banco->quoteName(self::TABELA, 'vt') . ' WHERE vt.visita_id = ' . $visita
            . '.id AND vt.inicio_em < ' . $ate . ' AND vt.fim_em > ' . $de . ')';
    }

    /** O começo do dia da visita que toca o período entre os dois parâmetros nomeados. */
    public static function inicioNoPeriodoEmSql(
        DatabaseInterface $banco,
        string $visita,
        string $de,
        string $ate
    ): string {
        return '(SELECT MIN(vi.inicio_em) FROM ' . $banco->quoteName(self::TABELA, 'vi') . ' WHERE vi.visita_id = '
            . $visita . '.id AND vi.inicio_em < ' . $ate . ' AND vi.fim_em > ' . $de . ')';
    }

    /**
     * Os dias vindos de emSql; vazio quando a visita não tem dias gravados.
     *
     * @return list<Intervalo>
     */
    public static function ler(?string $dias): array
    {
        $lidos = [];
        foreach (array_filter(explode(',', (string) $dias)) as $dia) {
            [$inicio, $fim] = array_pad(explode('|', $dia), 2, '');
            if ($inicio !== '' && $fim !== '' && $fim > $inicio) {
                $lidos[] = new Intervalo(new DateTimeImmutable($inicio), new DateTimeImmutable($fim));
            }
        }

        return $lidos;
    }

    /** @param list<array{0: string, 1: string}> $dias início e fim de cada dia, AAAA-MM-DD HH:MM */
    public function gravar(int $visitaId, array $dias): void
    {
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        foreach ($dias as $ordem => [$inicio, $fim]) {
            $registro = (object) [
                'visita_id' => $visitaId,
                'ordem' => $ordem + 1,
                'inicio_em' => $inicio,
                'fim_em' => $fim,
            ];
            $this->banco->insertObject(self::TABELA, $registro);
        }
    }

    /**
     * Para o formulário do painel: os dias no subformulário, AAAA-MM-DD HH:MM.
     *
     * @return array{dias: array<string, array{inicio_em: string, fim_em: string}>}
     */
    public function daVisita(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['inicio_em', 'fim_em'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER)
            ->order('ordem');
        $dias = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $n => $linha) {
            $dias['dias' . $n] = [
                'inicio_em' => substr((string) $linha->inicio_em, 0, 16),
                'fim_em' => substr((string) $linha->fim_em, 0, 16),
            ];
        }

        return ['dias' => $dias];
    }
}
