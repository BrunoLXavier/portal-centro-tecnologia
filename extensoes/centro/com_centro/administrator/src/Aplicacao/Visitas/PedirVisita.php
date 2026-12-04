<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeZone;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * Tela 4: qualquer pessoa pede uma visita pelo site. O aviso de conflito considera só visitas aprovadas,
 * para não revelar pedidos pendentes (RN-15, RN-18); sala ocupada, só para o gerente (chamado 22); sem login, valem
 * a armadilha e o limite (RN-23).
 */
final class PedirVisita
{
    private const TAMANHO_MAXIMO = 150;
    private const PROCEDENCIAS = ['nacional', 'internacional'];
    private const INICIATIVAS = ['interna', 'cliente'];

    private readonly DetectorDeConflito $detector;
    private readonly ConferenciasDoPedido $conferencias;

    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly OpcoesDoPedido $opcoes,
    ) {
        $this->detector = new DetectorDeConflito();
        $this->conferencias = new ConferenciasDoPedido($opcoes);
    }

    public function executar(
        PedidoDeVisita $pedido,
        ?Conta $conta,
        bool $enviarMesmoComConflito,
        string $chaveDoEnvio
    ): ResultadoDoPedido {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($pedido->caiuNaArmadilha) {
            return ResultadoDoPedido::enviado(null, []);
        }
        $agora = $this->relogio->agora();
        if ($conta === null && !$this->limitador->permite($chaveDoEnvio, $agora)) {
            return ResultadoDoPedido::bloqueado();
        }
        $erros = [];
        $intervalo = $this->conferencias->periodo($pedido->inicioEm, $pedido->fimEm, $agora, $erros);
        $this->conferirCampos($pedido, $erros);
        if ($erros !== [] || $intervalo === null) {
            return ResultadoDoPedido::invalido($erros);
        }
        $conflitos = $this->conflitosComAprovadas($intervalo, $pedido->salaId);
        // Chamado 22: sala ocupada por visita aprovada só o gerente pede; a administração decide.
        if ($conflitos !== [] && $conta?->ehGerente !== true) {
            return ResultadoDoPedido::invalido(['sala_id' => 'Esta sala está ocupada nesse horário. '
                . 'Escolha outra sala ou outro horário.']);
        }
        if ($conflitos !== [] && !$enviarMesmoComConflito) {
            return ResultadoDoPedido::conflito($conflitos);
        }
        // RN-48: o registro guarda o instante da ciência, em UTC como os outros instantes do registro.
        $cienteEm = $agora->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $id = $this->repositorio->registrar($pedido->paraDados($pedido->tipoId, $conta, $cienteEm), OrigemVisita::Site);
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }

        return ResultadoDoPedido::enviado($id, $conflitos);
    }

    /** @return list<VisitaPublica> */
    private function conflitosComAprovadas(Intervalo $intervalo, ?int $salaId): array
    {
        $alvo = new Visita(null, $intervalo, $salaId, EstadoVisita::Solicitada);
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

    /** @param array<string, string> $erros */
    private function conferirCampos(PedidoDeVisita $pedido, array &$erros): void
    {
        $this->conferirOrganizacoes($pedido, $erros);
        $this->conferirLista($pedido->objetivoId, $pedido->objetivoTexto, 'objetivo', $erros);
        $this->conferirOForms($pedido, $erros);
        if ($pedido->tipoId === null) {
            $erros['tipo_id'] = 'Preencha este campo.';
        }
        $this->conferencias->quemPede($pedido->quem, $erros);
        $this->conferencias->apoio($pedido->apoio, $erros);
        $this->conferencias->ciencia($pedido->ciente, $erros);
    }

    /**
     * RN-26: origem e iniciativa são escolhas fixas; "Qual projeto?" só com Sim.
     *
     * @param array<string, string> $erros
     */
    private function conferirOForms(PedidoDeVisita $pedido, array &$erros): void
    {
        if (!in_array($pedido->procedencia, self::PROCEDENCIAS, true)) {
            $erros['procedencia'] = 'Escolha Nacional ou Internacional.';
        }
        if ($pedido->areaInteresseId === null) {
            $erros['area_interesse_id'] = 'Escolha a área de interesse.';
        }
        if ($pedido->deProjeto === true && ($pedido->projeto === '' || mb_strlen($pedido->projeto) > 255)) {
            $erros['projeto'] = 'Diga qual projeto, com até 255 caracteres.';
        }
        if (!in_array($pedido->iniciativa, self::INICIATIVAS, true)) {
            $erros['iniciativa'] = 'Escolha de quem foi a iniciativa.';
        }
    }

    /**
     * RN-05: ao menos uma organização, da lista ou digitada; cada nome digitado com até 150 caracteres.
     *
     * @param array<string, string> $erros
     */
    private function conferirOrganizacoes(PedidoDeVisita $pedido, array &$erros): void
    {
        if ($pedido->organizacoes === [] && $pedido->organizacoesTexto === []) {
            $erros['organizacoes'] = 'Inclua ao menos uma organização, da lista ou digitada.';
        }
        foreach ($pedido->organizacoesTexto as $texto) {
            if (mb_strlen($texto) > self::TAMANHO_MAXIMO) {
                $erros['organizacoes_texto'] = 'Use até 150 caracteres em cada organização.';
            }
        }
    }

    /** @param array<string, string> $erros */
    private function conferirLista(int $id, string $texto, string $campo, array &$erros): void
    {
        if ($id === PedidoDeVisita::NAO_ESTA_NA_LISTA) {
            if ($texto === '' || mb_strlen($texto) > self::TAMANHO_MAXIMO) {
                $erros["{$campo}_texto"] = 'Digite o nome, com até 150 caracteres.';
            }
        } elseif ($id <= 0) {
            $erros["{$campo}_id"] = 'Escolha uma opção da lista.';
        }
    }
}
