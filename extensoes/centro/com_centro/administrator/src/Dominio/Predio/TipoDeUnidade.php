<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/** RN-42: o que cada unidade do prédio é; "Área" cobre o que não é instituto nem centro (chamado 33). */
enum TipoDeUnidade: string
{
    case InstitutoSenai = 'instituto_senai';
    case CentroSesi = 'centro_sesi';
    case Area = 'area';
}
