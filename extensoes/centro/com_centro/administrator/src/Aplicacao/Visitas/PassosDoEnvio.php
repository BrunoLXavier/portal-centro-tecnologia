<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * Os passos que todo pedido pelo site dá, visita ou evento: a armadilha e o limite sem login (RN-23), o conflito
 * só com aprovadas e a sala ocupada só para o gerente (RN-15, RN-18, chamado 22), e o registro do envio.
 */
final class PassosDoEnvio
{
    private readonly DetectorDeConflito $detector;

    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly LimitadorDeEnvios $limitador,
    ) {
        $this->detector = new DetectorDeConflito();
    }

    /** O resultado que encerra o envio antes de conferir; nulo quando ele segue. */
    public function barrar(
        bool $caiuNaArmadilha,
        ?Conta $conta,
        string $chave,
        DateTimeImmutable $agora
    ): ?ResultadoDoPedido {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($caiuNaArmadilha) {
            return ResultadoDoPedido::enviado(null, []);
        }
        if ($conta === null && !$this->limitador->permite($chave, $agora)) {
            return ResultadoDoPedido::bloqueado();
        }

        return null;
    }

    /**
     * O resultado que para o envio por causa da sala; nulo quando ele pode ser gravado.
     *
     * @param list<VisitaPublica> $conflitos os de conflitosComAprovadas
     */
    public function pararPelaSala(array $conflitos, ?Conta $conta, bool $enviarMesmoComConflito): ?ResultadoDoPedido
    {
        if ($conflitos !== [] && $conta?->ehGerente !== true) {
            return ResultadoDoPedido::invalido(['sala_id' => 'Esta sala está ocupada nesse horário. '
                . 'Escolha outra sala ou outro horário.']);
        }

        return $conflitos !== [] && !$enviarMesmoComConflito ? ResultadoDoPedido::conflito($conflitos) : null;
    }

    /**
     * @param list<Intervalo> $dias
     * @return list<VisitaPublica>
     */
    public function conflitosComAprovadas(Intervalo $intervalo, ?int $salaId, array $dias = []): array
    {
        // RN-200: com dias, o conflito é dia a dia; as noites entre eles ficam livres.
        $alvo = new Visita(null, $intervalo, $salaId, EstadoVisita::Solicitada, $dias);
        $conflitos = $this->detector->conflitos(
            $alvo,
            $this->repositorio->sobrepostas($intervalo),
            EscopoDoConflito::SoAprovadas
        );
        if ($conflitos === []) {
            return [];
        }
        $ids = array_map(static fn (Visita $visita): int => (int) $visita->id, $conflitos);

        return array_values(array_map(
            static fn (VisitaPublica $visita): VisitaPublica => $visita->comConflito(),
            $this->repositorio->publicas($ids)
        ));
    }

    /** RN-48: o registro guarda o instante da ciência, em UTC como os outros instantes do registro. */
    public function cienteEm(DateTimeImmutable $agora): string
    {
        return $agora->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** O envio sem login conta para o limite (RN-23). */
    public function registrarEnvio(?Conta $conta, string $chave, DateTimeImmutable $agora): void
    {
        if ($conta === null) {
            $this->limitador->registrar($chave, $agora);
        }
    }
}
