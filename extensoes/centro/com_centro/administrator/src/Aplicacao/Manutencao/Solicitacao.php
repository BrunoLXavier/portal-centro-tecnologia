<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;

/** Um pedido de manutenção como quem pediu o acompanha em Minhas solicitações (RN-63). */
final readonly class Solicitacao
{
    /** @param string $enviadoEm instante do envio, em UTC (Y-m-d H:i:s) */
    public function __construct(
        public int $numero,
        public TipoDeServico $tipo,
        public Prioridade $prioridade,
        public EstadoManutencao $estado,
        public string $descricao,
        public ?string $motivo,
        public string $enviadoEm,
    ) {
    }
}
