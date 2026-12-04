<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

/**
 * As fotos da notícia, num campo só (achado 86): até 10, na ordem do formulário, cada uma com a descrição e a
 * autorização de NoticiaEnviada pela mesma posição. A primeira enviada é a capa.
 */
final readonly class FotosDoEnvio
{
    public const LIMITE = 10;

    /** @param list<FotoDoEnvio> $todas uma por linha do formulário, enviada ou não */
    public function __construct(public array $todas = [])
    {
    }

    public function algumaEnviada(): bool
    {
        return $this->enviadas() !== [];
    }

    /** @return array<int, FotoDoEnvio> as que chegaram, pela posição no formulário */
    public function enviadas(): array
    {
        return array_filter($this->todas, static fn (FotoDoEnvio $foto): bool => $foto->enviada());
    }
}
