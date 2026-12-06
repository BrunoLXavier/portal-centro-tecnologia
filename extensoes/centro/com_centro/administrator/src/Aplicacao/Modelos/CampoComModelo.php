<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/**
 * Um campo de arquivo que aceita modelo (RN-152). O campo se escreve "bloco.campo", porque no Pedido administrativo as
 * chaves se repetem entre os tipos. Os rótulos são chaves de idioma.
 */
final readonly class CampoComModelo
{
    public function __construct(
        public string $formulario,
        public string $campo,
        public string $rotuloDoFormulario,
        public string $rotuloDoBloco,
        public string $rotuloDoCampo,
    ) {
    }

    public function bloco(): string
    {
        return explode('.', $this->campo, 2)[0];
    }

    public function chaveDoCampo(): string
    {
        return explode('.', $this->campo, 2)[1] ?? $this->campo;
    }
}
