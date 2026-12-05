<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegistroDeCaminhos;

/**
 * O que lê e guarda o pedido administrativo: os caminhos dos tipos, o repositório, os anexos, as listas editáveis,
 * a cifra (RN-107, RN-111) e o prédio, com as coordenações e os centros de custo (RN-134, RN-135).
 */
final readonly class GuardaDoAdministrativo
{
    public function __construct(
        public RegistroDeCaminhos $caminhos,
        public RepositorioDeAdministrativos $repositorio,
        public ArquivosDoAdministrativo $arquivos,
        public RepositorioDeOpcoes $opcoes,
        public Cifra $cifra,
        public RepositorioDoPredio $predio,
    ) {
    }
}
