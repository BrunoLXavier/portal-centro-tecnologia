<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

use InvalidArgumentException;

/** Opção de uma lista (RN-02): nome, ordem e situação; o complemento guarda, por exemplo, o andar da sala. */
final class Opcao
{
    public function __construct(
        public readonly ?int $id,
        public readonly Lista $lista,
        public readonly string $nome,
        public readonly ?string $complemento,
        public readonly int $ordem,
        public readonly bool $ativa,
    ) {
        if (trim($nome) === '') {
            throw new InvalidArgumentException('A opção precisa de um nome.');
        }
    }

    /** RN-02: opção já usada não é excluída, só desativada. */
    public function podeSerExcluida(int $usos): bool
    {
        return $usos === 0;
    }
}
