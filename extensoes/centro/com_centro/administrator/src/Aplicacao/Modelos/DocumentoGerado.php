<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/** O resultado de "Gerar PDF" (RN-156): o rascunho gravado, ou os erros por marcador, ou a falha da conversão. */
final readonly class DocumentoGerado
{
    /** @param array<string, string> $erros mensagem por chave do marcador */
    public function __construct(
        public int $id = 0,
        public int $paginas = 0,
        public bool $pedeAssinatura = false,
        public array $erros = [],
        public bool $falhou = false,
        public bool $limite = false,
    ) {
    }

    public function gerado(): bool
    {
        return $this->id > 0;
    }
}
