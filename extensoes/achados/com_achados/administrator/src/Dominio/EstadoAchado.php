<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/**
 * RN-ACH-07: estados do chamado, na ordem do fluxo. Lista protegida: o código depende deles para saber o que
 * está encerrado. Os nomes exibidos vêm das listas (porta Listas), nunca daqui.
 */
enum EstadoAchado: string
{
    case Aberto = 'aberto';
    case EmAnalise = 'em_analise';
    case Aceito = 'aceito';
    case Recusado = 'recusado';
    case EmDesenvolvimento = 'em_desenvolvimento';
    case Implantado = 'implantado';

    public function encerrado(): bool
    {
        return $this === self::Recusado || $this === self::Implantado;
    }
}
