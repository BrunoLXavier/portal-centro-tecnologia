<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

use DateTimeImmutable;

/** RN-ACH-11: a imagem vence N dias depois do encerramento; chamado aberto nunca vence. */
final class PoliticaDeRetencao
{
    public static function imagemVencida(?DateTimeImmutable $encerradoEm, DateTimeImmutable $agora, int $dias): bool
    {
        return $encerradoEm !== null && $agora >= $encerradoEm->modify("+{$dias} days");
    }
}
