<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OrganizacoesDoPedido;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * RN-05 (chamado 58): as organizações de cada visita, em #__centro_visitas_organizacoes. Cada linha é uma opção da
 * lista ou um nome digitado, que vira sugestão (RN-04); quando a sugestão é associada, a linha ganha a opção. Cada
 * linha guarda se a organização é nacional ou internacional (RN-201).
 */
final class OrganizacoesDaVisita
{
    public const TABELA = '#__centro_visitas_organizacoes';

    /** Separa os nomes no GROUP_CONCAT; não aparece em nome digitado, que é uma linha só. */
    private const SEPARADOR = "\n";

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /** Subconsulta com os nomes das organizações da visita do apelido dado, separados por quebra de linha. */
    public static function nomesEmSql(DatabaseInterface $banco, string $visita): string
    {
        return '(SELECT GROUP_CONCAT(COALESCE(oo.nome, vo.texto) ORDER BY vo.ordem SEPARATOR '
            . $banco->quote(self::SEPARADOR) . ') FROM ' . $banco->quoteName(self::TABELA, 'vo')
            . ' LEFT JOIN ' . $banco->quoteName('#__centro_opcoes', 'oo') . ' ON oo.id = vo.organizacao_id'
            . ' WHERE vo.visita_id = ' . $visita . '.id)';
    }

    /** "A", "A e B", "A, B e C". */
    public static function juntar(?string $nomes): string
    {
        $lista = self::separar($nomes);
        if (count($lista) < 2) {
            return $lista[0] ?? '';
        }
        $ultima = array_pop($lista);

        return implode(', ', $lista) . ' e ' . $ultima;
    }

    public function gravar(int $visitaId, OrganizacoesDoPedido $organizacoes): void
    {
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        foreach ($organizacoes->linhas as $ordem => $linha) {
            $registro = (object) [
                'visita_id' => $visitaId,
                'organizacao_id' => $linha['id'],
                'texto' => $linha['texto'],
                'procedencia' => $linha['procedencia'] === '' ? null : $linha['procedencia'],
                'ordem' => $ordem + 1,
            ];
            $this->banco->insertObject(self::TABELA, $registro);
        }
    }

    /**
     * Para o formulário do painel: as listas de antes e as linhas do subformulário (RN-201).
     *
     * @return array{organizacoes: list<int>, organizacoes_texto: string, linhas_organizacoes: array<string, mixed>}
     */
    public function daVisita(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['organizacao_id', 'texto', 'procedencia'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER)
            ->order('ordem');
        $ids = [];
        $textos = [];
        $linhas = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $n => $linha) {
            $linhas['linhas_organizacoes' . $n] = [
                'organizacao' => $linha->organizacao_id === null ? '' : (string) $linha->organizacao_id,
                'texto' => (string) $linha->texto,
                'procedencia' => (string) $linha->procedencia,
            ];
            if ($linha->organizacao_id !== null) {
                $ids[] = (int) $linha->organizacao_id;
            } else {
                $textos[] = (string) $linha->texto;
            }
        }

        return [
            'organizacoes' => $ids,
            'organizacoes_texto' => implode("\n", $textos),
            'linhas_organizacoes' => $linhas,
        ];
    }

    /**
     * Os nomes vindos de nomesEmSql, um por item.
     *
     * @return list<string>
     */
    public static function separar(?string $nomes): array
    {
        return array_values(array_filter(
            explode(self::SEPARADOR, (string) $nomes),
            static fn (string $nome): bool => $nome !== ''
        ));
    }
}
