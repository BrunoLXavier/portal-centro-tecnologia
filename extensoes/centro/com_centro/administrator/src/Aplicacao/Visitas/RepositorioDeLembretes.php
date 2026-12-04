<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;

/** Porta dos lembretes de "Contar como foi" (RN-54). */
interface RepositorioDeLembretes
{
    /**
     * Os pedidos que a conta fez pelo site, já realizados, sem notícia enviada ligada e sem lembrete dispensado.
     *
     * @return list<Lembrete> do mais recente
     */
    public function pendentesDaConta(int $contaId): array;

    /** Marca o lembrete como dispensado só quando o pedido é da conta; diz se marcou. */
    public function dispensar(int $contaId, int $visitaId, DateTimeImmutable $quando): bool;
}
