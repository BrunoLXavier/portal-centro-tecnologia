<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/**
 * RN-54: Minha área e Minhas visitas lembram quem pediu de contar como foi. O lembrete some quando a pessoa envia
 * uma notícia ligada ao pedido ou o dispensa; pedido sem login não tem lembrete. O site não manda e-mail.
 */
final class LembretesDeContar
{
    public function __construct(private readonly RepositorioDeLembretes $repositorio)
    {
    }

    /** @return list<Lembrete> */
    public function daConta(int $contaId): array
    {
        return $contaId > 0 ? $this->repositorio->pendentesDaConta($contaId) : [];
    }
}
