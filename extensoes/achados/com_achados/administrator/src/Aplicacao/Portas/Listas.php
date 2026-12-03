<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao\Portas;

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;

/** Nomes exibidos dos estados e dos tipos (listas protegidas, só o nome é editável). Ponto de extensão (RN-ACH-13). */
interface Listas
{
    public function nomeDoEstado(EstadoAchado $estado): string;

    public function nomeDoTipo(TipoMarcacao $tipo): string;
}
