<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Modelos;

/** Um marcador {{chave}} do Word e a configuração que a administração dá a ele (RN-153). */
final readonly class Marcador
{
    /**
     * @param string|null $origem "solicitante.<campo>" ou "formulario.<campo>"; null quando a pessoa digita
     */
    public function __construct(
        public string $chave,
        public string $nome = '',
        public string $ajuda = '',
        public TipoDeMarcador $tipo = TipoDeMarcador::Texto,
        public bool $obrigatorio = false,
        public bool $sensivel = false,
        public ?string $origem = null,
        public int $ordem = 0,
    ) {
    }

    /** RN-153: nome e ajuda preenchidos (pedido do Bruno e resposta 2A do terceiro questionário). */
    public function configurado(): bool
    {
        return trim($this->nome) !== '' && trim($this->ajuda) !== '';
    }

    public function naOrdem(int $ordem): self
    {
        return new self(
            $this->chave,
            $this->nome,
            $this->ajuda,
            $this->tipo,
            $this->obrigatorio,
            $this->sensivel,
            $this->origem,
            $ordem
        );
    }
}
