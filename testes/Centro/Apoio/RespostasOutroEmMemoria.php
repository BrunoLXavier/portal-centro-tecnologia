<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;

/** Dublê da porta do "Outro" (RN-179): guarda as respostas de cada pedido na memória. */
final class RespostasOutroEmMemoria implements RespostasOutro
{
    /** @var array<string, array<string, \Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro>> */
    public array $guardadas = [];

    public function guardar(OrigemDaSugestao $origem, array $respostas, DateTimeImmutable $quando): void
    {
        foreach ($respostas as $resposta) {
            $this->guardadas[$origem->formulario . ':' . $origem->pedidoId][$resposta->campo] = $resposta;
        }
    }

    public function doPedido(OrigemDaSugestao $origem): array
    {
        return $this->guardadas[$origem->formulario . ':' . $origem->pedidoId] ?? [];
    }
}
