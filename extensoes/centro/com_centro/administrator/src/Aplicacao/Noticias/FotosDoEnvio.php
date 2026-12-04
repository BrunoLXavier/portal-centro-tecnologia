<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

/** A foto da notícia e as "Mais fotos" (até 10), cada uma com a descrição, na ordem do formulário (RN-44). */
final readonly class FotosDoEnvio
{
    public const LIMITE_DE_MAIS_FOTOS = 10;

    /** @param list<FotoDoEnvio> $mais na ordem das descrições de NoticiaEnviada::$maisFotosDescricoes */
    public function __construct(public FotoDoEnvio $principal, public array $mais = [])
    {
    }

    public function algumaEnviada(): bool
    {
        return $this->principal->enviada() || $this->maisEnviadas() !== [];
    }

    /** @return array<int, FotoDoEnvio> as que chegaram, pela posição no formulário */
    public function maisEnviadas(): array
    {
        return array_filter($this->mais, static fn (FotoDoEnvio $foto): bool => $foto->enviada());
    }
}
