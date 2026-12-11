<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * Tela 4, chamado 22: as salas que visitas aprovadas ocupam num horário, para o formulário marcar antes do envio.
 * Só as aprovadas, como o aviso de conflito: pedido pendente não aparece (RN-15, RN-18).
 */
final class ConsultarSalasOcupadas
{
    public function __construct(private readonly RepositorioDeVisitas $repositorio)
    {
    }

    /**
     * @param list<Intervalo> $dias os dias pedidos (RN-199); vazio vale o período inteiro
     * @return list<Visita> as aprovadas com sala que se sobrepõem a algum dia pedido (RN-14, RN-200)
     */
    public function executar(Intervalo $intervalo, array $dias = []): array
    {
        return array_values(array_filter(
            $this->repositorio->sobrepostas($intervalo),
            static fn (Visita $visita): bool => $visita->salaId !== null
                && EscopoDoConflito::SoAprovadas->considera($visita->estado())
                && $visita->sobrepoe(new Visita(null, $intervalo, $visita->salaId, $visita->estado(), $dias))
        ));
    }
}
