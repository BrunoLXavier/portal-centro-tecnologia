<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** O que um formulário tem, declarado no código: a única fonte dos seus blocos e campos (ADR 0008). */
final readonly class Catalogo
{
    /** @param list<BlocoDoCatalogo> $blocos */
    public function __construct(
        public string $chave,
        public string $titulo,
        public array $blocos,
        public ?string $paginaNoSite = null,
    ) {
    }

    public function bloco(string $chave): ?BlocoDoCatalogo
    {
        foreach ($this->blocos as $bloco) {
            if ($bloco->chave === $chave) {
                return $bloco;
            }
        }

        return null;
    }

    /** @return list<string> as chaves dos catálogos comuns que o formulário usa */
    public function comuns(): array
    {
        return array_values(array_filter(array_map(static fn (BlocoDoCatalogo $b) => $b->comum, $this->blocos)));
    }
}
