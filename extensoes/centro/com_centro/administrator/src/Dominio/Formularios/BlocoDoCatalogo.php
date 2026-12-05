<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** Um bloco do formulário; com $comum, os campos vêm do catálogo comum (Solicitante, Visitantes) e $campos é vazio. */
final readonly class BlocoDoCatalogo
{
    /** @param list<CampoDoCatalogo> $campos */
    public function __construct(
        public string $chave,
        public string $titulo,
        public array $campos = [],
        public PosicaoDoBloco $posicao = PosicaoDoBloco::Livre,
        public ?string $comum = null,
    ) {
    }

    public function campo(string $chave): ?CampoDoCatalogo
    {
        foreach ($this->campos as $campo) {
            if ($campo->chave === $chave) {
                return $campo;
            }
        }

        return null;
    }
}
