<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio\JoomlaMinimo;

use Stringable;

/** A consulta UPDATE do banco de teste: só os métodos que o ConfigurarBarraDoPainel chama. */
final class ConsultaEmSqlite implements Stringable
{
    private string $tabela = '';

    /** @var list<string> */
    private array $sets = [];

    /** @var list<string> */
    private array $condicoes = [];

    public function __construct(private readonly BancoEmSqlite $banco)
    {
    }

    public function update(string $tabela): self
    {
        $this->tabela = $tabela;

        return $this;
    }

    public function set(string $atribuicao): self
    {
        $this->sets[] = $atribuicao;

        return $this;
    }

    public function where(string $condicao): self
    {
        $this->condicoes[] = $condicao;

        return $this;
    }

    /** @param list<string> $valores */
    public function whereIn(string $coluna, array $valores, string $tipo = 'string'): self
    {
        $this->condicoes[] = $coluna . ' IN (' . implode(', ', array_map($this->banco->quote(...), $valores)) . ')';

        return $this;
    }

    public function __toString(): string
    {
        return 'UPDATE ' . $this->tabela . ' SET ' . implode(', ', $this->sets)
            . ' WHERE ' . implode(' AND ', $this->condicoes);
    }
}
