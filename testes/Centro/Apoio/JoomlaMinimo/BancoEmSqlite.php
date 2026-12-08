<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio\JoomlaMinimo;

use PDO;

/**
 * Banco de teste em SQLite na memória, com a parte do banco do Joomla que o ConfigurarBarraDoPainel usa: a consulta
 * montada pelos mesmos métodos vira SQL de verdade e roda sobre uma tabela de módulos.
 */
final class BancoEmSqlite
{
    public readonly PDO $pdo;

    private string $sql = '';

    public function __construct()
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function getQuery(bool $nova = false): ConsultaEmSqlite
    {
        return new ConsultaEmSqlite($this);
    }

    public function quoteName(string $nome): string
    {
        return '"' . str_replace('#__', 'j_', $nome) . '"';
    }

    public function quote(string $valor): string
    {
        return $this->pdo->quote($valor);
    }

    public function setQuery(ConsultaEmSqlite $consulta): self
    {
        $this->sql = (string) $consulta;

        return $this;
    }

    public function execute(): bool
    {
        $this->pdo->exec($this->sql);

        return true;
    }
}
