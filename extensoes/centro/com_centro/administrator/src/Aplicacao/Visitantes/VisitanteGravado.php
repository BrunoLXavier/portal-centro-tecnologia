<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

/** Um visitante já gravado, para a correção (RN-100): o CPF volta só nos dois últimos dígitos. */
final readonly class VisitanteGravado
{
    public function __construct(
        public int $id,
        public string $nome,
        public string $email,
        public string $empresa,
        public string $cargo,
        public string $telefone,
        public ?string $cpfFinais,
        public ?bool $primeiraVez,
    ) {
    }
}
