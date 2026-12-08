<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

/**
 * RF-78: o pedido de onde veio um texto do "Outro". O formulário é a chave do catálogo (visita, evento, noticia, acesso
 * ou administrativo) e o pedido é o número do registro dele.
 */
final readonly class OrigemDaSugestao
{
    public function __construct(public string $formulario, public int $pedidoId)
    {
    }
}
