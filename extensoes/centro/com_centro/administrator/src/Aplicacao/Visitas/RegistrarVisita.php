<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use InvalidArgumentException;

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
        $intervalo = $this->intervalo($dados, $erros);
        $this->conferirEstado($dados, $erros);
        $this->conferirCampos($dados, $erros);
        if ($erros !== [] || $intervalo === null) {
            return ResultadoDoRegistro::invalido($erros);
        }
        $alvo = new Visita($dados->id, $intervalo, $dados->salaId, $dados->estado);
        $conflitos = $this->detector->conflitos(
            $alvo,
            $this->repositorio->doDia($intervalo->inicio),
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

    /** @param array<string, string> $erros */
    private function intervalo(DadosDaVisita $dados, array &$erros): ?Intervalo
    {
        $instantes = $dados->instantes();
        if ($instantes === null) {
            $erros['data'] = 'Informe a data, o início e o fim.';

            return null;
        }
        [$inicio, $fim] = $instantes;
        try {
            $intervalo = new Intervalo($inicio, $fim);
        } catch (InvalidArgumentException $erro) {
            $erros['fim'] = $erro->getMessage();

            return null;
        }
        if (!$this->grade->aceitaODia($inicio)) {
            $erros['data'] = 'Não há visitas neste dia da semana.';
        } elseif (!$this->grade->aceita($intervalo)) {
            $erros['inicio'] = 'Escolha horários de 30 em 30 minutos, dentro do horário de funcionamento.';
        }

        return $intervalo;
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

    /** @param array<string, string> $erros */
    private function conferirCampos(DadosDaVisita $dados, array &$erros): void
    {
        if ($dados->organizacaoId === null && $dados->organizacaoTexto === null) {
            $erros['organizacao_id'] = 'Escolha a organização visitante ou o evento.';
        }
        if ($dados->email !== '' && filter_var($dados->email, FILTER_VALIDATE_EMAIL) === false) {
            $erros['email'] = 'O e-mail de contato não parece válido.';
        }
    }
}
