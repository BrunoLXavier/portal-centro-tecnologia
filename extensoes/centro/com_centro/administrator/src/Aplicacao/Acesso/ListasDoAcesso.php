<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

/** As opções ativas das listas do acesso, com as marcas que a administração mantém (RN-88). */
interface ListasDoAcesso
{
    public function opcoes(): OpcoesDoAcesso;
}
