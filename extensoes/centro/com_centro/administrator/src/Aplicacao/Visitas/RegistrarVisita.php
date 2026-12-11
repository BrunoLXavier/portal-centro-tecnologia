<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\ConferenciaDosDias;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * Tela 10: a administração registra ou edita uma visita. O aviso de conflito considera solicitadas e
 * aprovadas, e só grava com conflito depois da confirmação (RN-16).
 */
final class RegistrarVisita
{
    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly GradeDeHorarios $grade,
        private readonly DetectorDeConflito $detector,
    ) {
    }

    public function executar(DadosDaVisita $dados, bool $salvarMesmoComConflito): ResultadoDoRegistro
    {
        $erros = [];
        $dias = $this->dias($dados, $erros);
        $this->conferirEstado($dados, $erros);
        $this->conferirCampos($dados, $erros);
        if ($erros !== [] || $dias === null || $dias === []) {
            return ResultadoDoRegistro::invalido($erros);
        }
        $intervalo = new Intervalo($dias[0]->inicio, $dias[count($dias) - 1]->fim);
        $alvo = new Visita($dados->id, $intervalo, $dados->salaId, $dados->estado, $dias);
        $conflitos = $this->detector->conflitos(
            $alvo,
            $this->repositorio->sobrepostas($intervalo),
            EscopoDoConflito::SolicitadasEAprovadas
        );
        if ($conflitos !== [] && !$salvarMesmoComConflito) {
            return ResultadoDoRegistro::conflito($conflitos);
        }

        return ResultadoDoRegistro::salvo(
            $this->repositorio->registrar($dados, OrigemVisita::Administracao),
            $conflitos
        );
    }

    /**
     * RN-199: cada dia na mesma data e dentro da grade (RN-13); o painel registra também dias que já passaram.
     *
     * @param array<string, string> $erros
     * @return ?list<Intervalo> os dias, em ordem
     */
    private function dias(DadosDaVisita $dados, array &$erros): ?array
    {
        if ($dados->dias === []) {
            $erros['dias'] = 'Informe a data e a hora do início e do fim.';

            return null;
        }
        [$intervalos, $problemas] = (new ConferenciaDosDias($this->grade))->conferir($dados->dias, null);
        if ($problemas !== []) {
            $erros['dias'] = implode(' ', $problemas);

            return null;
        }

        return $intervalos;
    }

    /** @param array<string, string> $erros */
    private function conferirEstado(DadosDaVisita $dados, array &$erros): void
    {
        if ($dados->estado->exigeMotivo() && $dados->motivoId === null) {
            $erros['motivo_id'] = 'Escolha o motivo da recusa ou do cancelamento.';
        }
        if ($dados->id === null) {
            if (!in_array($dados->estado, [EstadoVisita::Solicitada, EstadoVisita::Aprovada], true)) {
                $erros['estado'] = 'Uma visita nova entra como solicitada ou aprovada.';
            }

            return;
        }
        $atual = $this->repositorio->visita($dados->id);
        if ($atual === null) {
            $erros['id'] = 'Visita não encontrada.';
        } elseif ($atual->estado() !== $dados->estado && !$atual->estado()->podeIrPara($dados->estado)) {
            $erros['estado'] = "Uma visita {$atual->estado()->value} não pode passar a {$dados->estado->value}.";
        }
    }

    /** RN-201: na visita, cada organização das linhas do painel diz se é nacional ou internacional. */
    private static function faltaProcedencia(DadosDaVisita $dados): bool
    {
        $organizacoes = $dados->organizacoesDoPedido;

        return $dados->natureza === NaturezaPedido::Visita && $organizacoes->emLinhas
            && $organizacoes->procedenciaFaltando();
    }

    /** @param array<string, string> $erros */
    private function conferirCampos(DadosDaVisita $dados, array &$erros): void
    {
        // O Pedir evento não pede organizações visitantes: a regra vale só para a visita.
        $visita = $dados->natureza === NaturezaPedido::Visita;
        if ($visita && $dados->organizacoes === [] && $dados->organizacoesTexto === []) {
            $erros['organizacoes'] = 'Inclua ao menos uma organização visitante (RN-05).';
        } elseif (self::faltaProcedencia($dados)) {
            $erros['linhas_organizacoes'] = 'Marque se cada organização é nacional ou internacional (RN-201).';
        }
        if ($dados->email !== '' && filter_var($dados->email, FILTER_VALIDATE_EMAIL) === false) {
            $erros['email'] = 'O e-mail de contato não parece válido.';
        }
    }
}
