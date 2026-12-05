<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * Um campo de anexo que o caminho abriu (RN-109): até $maximo arquivos de até $bytes, obrigatório ou não; a
 * configuração do formulário pode mudar os três (RN-118).
 */
final readonly class CampoDeAnexo
{
    public const MAXIMO_PADRAO = 10;

    public function __construct(
        public string $nome,
        public int $maximo = self::MAXIMO_PADRAO,
        public bool $obrigatorio = true,
        public int $bytes = RegraDosAnexos::MAXIMO_DE_BYTES,
    ) {
    }
}
