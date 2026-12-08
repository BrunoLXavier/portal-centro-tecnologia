<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Listas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;

/** RN-179 e RF-78: os textos do "Outro" de um pedido, guardados com ele. */
interface RespostasOutro
{
    /**
     * Grava as respostas com o pedido e cada item como sugestão pendente da lista, com a origem (RN-04); as vazias
     * ficam de fora.
     *
     * @param list<RespostaOutro> $respostas
     */
    public function guardar(OrigemDaSugestao $origem, array $respostas, DateTimeImmutable $quando): void;

    /** @return array<string, RespostaOutro> pelo campo, na ordem em que vieram */
    public function doPedido(OrigemDaSugestao $origem): array;
}
