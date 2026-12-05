<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

final class RepositorioDeVisitasEmMemoria implements RepositorioDeVisitas
{
    /** @var array<int, Visita> */
    public array $visitas = [];

    /** @var array<int, OrigemVisita> */
    public array $origens = [];

    /** @var array<int, ?int> */
    public array $motivos = [];

    /** @var array<int, DadosDaVisita> o que cada registrar recebeu */
    public array $dados = [];

    /** @var array<int, string> nome da organização por ID de visita, para publicas() */
    public array $organizacoes = [];

    /** @var array<int, string> unidade solicitante por ID de visita, para publicas() */
    public array $unidades = [];

    public function guardar(Visita $visita): void
    {
        $this->visitas[(int) $visita->id] = $visita;
    }

    public function visita(int $id): ?Visita
    {
        return isset($this->visitas[$id]) ? clone $this->visitas[$id] : null;
    }

    public function sobrepostas(Intervalo $intervalo): array
    {
        return array_values(array_filter(
            $this->visitas,
            static fn (Visita $v): bool => $v->intervalo->sobrepoe($intervalo)
        ));
    }

    public function registrar(DadosDaVisita $dados, OrigemVisita $origem): int
    {
        $id = $dados->id ?? (max([0, ...array_keys($this->visitas)]) + 1);
        $this->visitas[$id] = new Visita($id, new Intervalo(
            new DateTimeImmutable($dados->inicioEm),
            new DateTimeImmutable($dados->fimEm)
        ), $dados->salaId, $dados->estado);
        $this->origens[$id] ??= $origem;
        $this->dados[$id] = $dados;

        return $id;
    }

    public function publicas(array $ids): array
    {
        $publicas = [];
        foreach ($ids as $id) {
            $visita = $this->visitas[$id];
            $sala = $visita->salaId === null ? null : "Sala {$visita->salaId}";
            $publicas[$id] = new VisitaPublica(
                $visita->intervalo,
                $this->organizacoes[$id] ?? '',
                $sala,
                false,
                unidade: $this->unidades[$id] ?? ''
            );
        }

        return $publicas;
    }

    public function publicasEntre(DateTimeImmutable $primeiroDia, DateTimeImmutable $ultimoDia): array
    {
        [$de, $ate] = [$primeiroDia->format('Y-m-d'), $ultimoDia->format('Y-m-d')];

        return $this->ordenadas(array_filter($this->visitas, static function (Visita $v) use ($de, $ate): bool {
            $dia = $v->intervalo->inicio->format('Y-m-d');

            return $v->estado()->ehPublico() && $dia >= $de && $dia <= $ate;
        }));
    }

    public function proximaAprovadaDepois(DateTimeImmutable $instante): ?Visita
    {
        $local = $instante->format('Y-m-d H:i:s');

        return $this->ordenadas(array_filter(
            $this->visitas,
            static fn (Visita $v): bool => $v->estado() === EstadoVisita::Aprovada
                && $v->intervalo->inicio->format('Y-m-d H:i:s') > $local
        ))[0] ?? null;
    }

    public function aprovadasTerminadasAte(DateTimeImmutable $instante): array
    {
        $local = $instante->format('Y-m-d H:i:s');

        return $this->ordenadas(array_filter(
            $this->visitas,
            static fn (Visita $v): bool => $v->estado() === EstadoVisita::Aprovada
                && $v->intervalo->fim->format('Y-m-d H:i:s') <= $local
        ));
    }

    /**
     * @param array<int, Visita> $visitas
     * @return list<Visita>
     */
    private function ordenadas(array $visitas): array
    {
        usort($visitas, static fn (Visita $a, Visita $b): int => $a->intervalo->inicio <=> $b->intervalo->inicio);

        return array_map(static fn (Visita $v): Visita => clone $v, $visitas);
    }

    public function gravarEstado(Visita $visita): void
    {
        $this->visitas[(int) $visita->id] = $visita;
        $this->motivos[(int) $visita->id] = $visita->motivoId();
    }
}
