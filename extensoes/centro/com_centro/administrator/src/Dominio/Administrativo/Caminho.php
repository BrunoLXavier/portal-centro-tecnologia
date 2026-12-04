<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * Um tipo do pedido administrativo com as suas perguntas e desvios, como no Forms (RN-107). Cada caminho lê só o que
 * o próprio tipo pede; tipo novo é um caminho novo no registro, sem mudar quem usa.
 */
interface Caminho
{
    public function tipo(): TipoAdministrativo;

    public function ler(Leitura $leitura): void;
}
