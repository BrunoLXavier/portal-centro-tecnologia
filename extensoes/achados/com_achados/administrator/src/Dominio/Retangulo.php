<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/** Área de uma marcação, em fração da largura e da altura da captura (de 0 a 1), para valer em qualquer tamanho. */
final class Retangulo
{
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly float $largura,
        public readonly float $altura
    ) {
        foreach ([$x, $y, $largura, $altura] as $medida) {
            if ($medida < 0 || $medida > 1) {
                throw new RegistroInvalido('area_fora_da_captura');
            }
        }
    }
}
