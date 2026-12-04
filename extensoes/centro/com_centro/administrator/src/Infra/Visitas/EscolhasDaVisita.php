<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DetalhesDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Escolhas múltiplas do pedido (RN-26, RN-27): laboratórios, públicos e necessidades do evento. */
final class EscolhasDaVisita
{
    public const TABELA = '#__centro_visitas_escolhas';

    private const SEPARADOR = "\n";

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /**
     * Troca as escolhas do pedido pelas do formulário.
     *
     * @param array<string, list<int>> $escolhas IDs por campo de DetalhesDoPedido::LISTAS_MULTIPLAS
     */
    public function gravar(int $visitaId, array $escolhas): void
    {
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        foreach (DetalhesDoPedido::LISTAS_MULTIPLAS as $campo => $lista) {
            foreach ($escolhas[$campo] ?? [] as $opcaoId) {
                $linha = (object) ['visita_id' => $visitaId, 'lista' => $lista->value, 'opcao_id' => $opcaoId];
                $this->banco->insertObject(self::TABELA, $linha);
            }
        }
    }

    /** @return array<string, list<int>> IDs escolhidos por campo de DetalhesDoPedido::LISTAS_MULTIPLAS */
    public function daVisita(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['lista', 'opcao_id'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $porLista = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $porLista[(string) $linha->lista][] = (int) $linha->opcao_id;
        }
        $escolhas = [];
        foreach (DetalhesDoPedido::LISTAS_MULTIPLAS as $campo => $lista) {
            $escolhas[$campo] = $porLista[$lista->value] ?? [];
        }

        return $escolhas;
    }

    /** Subconsulta com os nomes das opções escolhidas na lista, em ordem de lista, para o pedido com o apelido dado. */
    public static function nomesEmSql(DatabaseInterface $banco, string $visita, Lista $lista): string
    {
        return '(SELECT GROUP_CONCAT(eo.nome ORDER BY eo.ordem, eo.nome SEPARATOR '
            . $banco->quote(self::SEPARADOR) . ') FROM ' . $banco->quoteName(self::TABELA, 've')
            . ' INNER JOIN ' . $banco->quoteName('#__centro_opcoes', 'eo') . ' ON eo.id = ve.opcao_id'
            . ' WHERE ve.visita_id = ' . $visita . '.id AND ve.lista = ' . $banco->quote($lista->value) . ')';
    }

    /** @return list<string> */
    public static function separar(?string $nomes): array
    {
        return array_values(array_filter(
            explode(self::SEPARADOR, (string) $nomes),
            static fn (string $nome): bool => $nome !== ''
        ));
    }
}
