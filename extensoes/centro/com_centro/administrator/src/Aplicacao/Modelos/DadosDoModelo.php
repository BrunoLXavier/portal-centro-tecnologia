<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/** O que a ficha do modelo envia (RF-74). */
final readonly class DadosDoModelo
{
    /**
     * @param array<string, array<string, string>> $marcadores por chave: nome, ajuda, tipo, obrigatorio, sensivel e
     *     origem
     * @param string|null $word o caminho temporário do Word enviado agora, quando há
     */
    public function __construct(
        public int $id,
        public string $nome,
        public string $formulario,
        public string $campo,
        public bool $pedeAssinatura,
        public bool $publicado,
        public array $marcadores,
        public ?string $word = null,
    ) {
    }
}
