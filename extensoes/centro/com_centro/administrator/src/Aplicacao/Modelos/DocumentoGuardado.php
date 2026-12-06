<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;

/**
 * Um PDF gerado no site (RN-156, RN-157): preso à sessão até o envio, depois ao pedido. Os valores sensíveis ficam
 * cifrados em $cifrados; os dois se esvaziam quando o pedido chega ao fim.
 */
final readonly class DocumentoGuardado
{
    /**
     * @param array<string,string> $valores
     * @param array<string,string> $cifrados o texto cifrado de cada valor sensível
     */
    public function __construct(
        public int $id,
        public int $modeloId,
        public string $formulario,
        public string $campo,
        public ?int $pedidoId,
        public int $versao,
        public string $sessao,
        public ?int $donoId,
        public array $valores,
        public array $cifrados,
        public string $arquivo,
        public int $bytes,
        public DateTimeImmutable $criadoEm,
    ) {
    }
}
