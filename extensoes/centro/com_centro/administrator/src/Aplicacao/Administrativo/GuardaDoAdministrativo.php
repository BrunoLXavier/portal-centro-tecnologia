<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;

/** O que guarda e lê o pedido administrativo: o repositório, os anexos, as listas editáveis e a cifra (RN-111). */
final readonly class GuardaDoAdministrativo
{
    public function __construct(
        public RepositorioDeAdministrativos $repositorio,
        public ArquivosDoAdministrativo $arquivos,
        public RepositorioDeOpcoes $opcoes,
        public Cifra $cifra,
    ) {
    }
}
