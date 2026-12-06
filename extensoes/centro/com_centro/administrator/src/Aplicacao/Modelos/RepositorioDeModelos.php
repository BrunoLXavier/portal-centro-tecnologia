<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;

/** Os modelos e os seus marcadores (RN-152, RN-153). */
interface RepositorioDeModelos
{
    public function modelo(int $id): ?ModeloDeDocumento;

    public function doCampo(string $formulario, string $campo): ?ModeloDeDocumento;

    /** @return list<ModeloDeDocumento> todos, publicados ou não, pelo nome; com busca, só os que a têm no nome */
    public function todos(string $busca = ''): array;

    /** Grava o modelo e troca os marcadores pelos dele; devolve o id. */
    public function gravar(ModeloDeDocumento $modelo, DateTimeImmutable $quando): int;

    public function apagar(int $id): void;
}
