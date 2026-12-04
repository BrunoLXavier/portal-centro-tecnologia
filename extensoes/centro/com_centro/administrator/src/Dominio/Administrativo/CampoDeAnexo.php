<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/** Um campo de anexo que o caminho abriu (RN-109): até $maximo arquivos, obrigatório ou não. */
final readonly class CampoDeAnexo
{
    public const MAXIMO_PADRAO = 10;

    public function __construct(
        public string $nome,
        public int $maximo = self::MAXIMO_PADRAO,
        public bool $obrigatorio = true,
    ) {
    }
}
