<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\RepositorioDeModelos;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;

/** Repositório falso dos modelos de documentos (RN-152). */
final class ModelosEmMemoria implements RepositorioDeModelos
{
    /** @var array<int, ModeloDeDocumento> */
    private array $modelos = [];

    public function __construct(ModeloDeDocumento ...$modelos)
    {
        foreach ($modelos as $modelo) {
            $this->modelos[$modelo->id] = $modelo;
        }
    }

    public function modelo(int $id): ?ModeloDeDocumento
    {
        return $this->modelos[$id] ?? null;
    }

    public function doCampo(string $formulario, string $campo): ?ModeloDeDocumento
    {
        foreach ($this->modelos as $modelo) {
            if ($modelo->formulario === $formulario && $modelo->campo === $campo) {
                return $modelo;
            }
        }

        return null;
    }

    public function todos(string $busca = ''): array
    {
        return array_values($this->modelos);
    }

    public function gravar(ModeloDeDocumento $modelo, DateTimeImmutable $quando): int
    {
        $this->modelos[$modelo->id] = $modelo;

        return $modelo->id;
    }

    public function apagar(int $id): void
    {
        unset($this->modelos[$id]);
    }
}
