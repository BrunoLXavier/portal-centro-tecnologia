<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use InvalidArgumentException;

/**
 * Tela 4, chamado 22: as salas que visitas aprovadas ocupam num horário, para o formulário marcar antes do envio.
 * Só as aprovadas, como o aviso de conflito: pedido pendente não aparece (RN-15, RN-18).
 */
final class ConsultarSalasOcupadas
{
    public function __construct(private readonly RepositorioDeVisitas $repositorio)
    {
    }

    /** @return list<Visita> as aprovadas com sala que se sobrepõem ao horário; vazia se o horário não vale */
    public function executar(string $data, string $inicio, string $fim): array
    {
        $pedido = new PedidoDeVisita(['data' => $data, 'inicio' => $inicio, 'fim' => $fim]);
        $instantes = $pedido->paraDados(null, null)->instantes();
        if ($instantes === null) {
            return [];
        }
        try {
            $intervalo = new Intervalo(...$instantes);
        } catch (InvalidArgumentException) {
            return [];
        }

        return array_values(array_filter(
            $this->repositorio->doDia($intervalo->inicio),
            static fn (Visita $visita): bool => $visita->salaId !== null
                && EscopoDoConflito::SoAprovadas->considera($visita->estado())
                && $visita->intervalo->sobrepoe($intervalo)
        ));
    }
}
