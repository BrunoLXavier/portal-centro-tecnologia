<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarAdministracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;

/**
 * Tela 4: qualquer pessoa pede uma visita pelo site. O aviso de conflito considera só visitas aprovadas,
 * para não revelar pedidos pendentes (RN-15, RN-18); sala ocupada, só para o gerente (chamado 22); sem login, valem
 * a armadilha e o limite (RN-23).
 */
final class PedirVisita
{
    private const TAMANHO_MAXIMO = 150;
    private const PROCEDENCIAS = ['nacional', 'internacional'];

    private readonly PassosDoEnvio $passos;
    private readonly ConferenciasDoPedido $conferencias;

    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        OpcoesDoPedido $opcoes,
        private readonly AvisarAdministracao $aviso,
        private readonly RespostasOutro $outros,
    ) {
        $this->passos = new PassosDoEnvio($repositorio, $limitador);
        $this->conferencias = new ConferenciasDoPedido($opcoes);
    }

    public function executar(
        PedidoDeVisita $pedido,
        ?Conta $conta,
        bool $enviarMesmoComConflito,
        string $chaveDoEnvio
    ): ResultadoDoPedido {
        $agora = $this->relogio->agora();
        $barrado = $this->passos->barrar($pedido->caiuNaArmadilha, $conta, $chaveDoEnvio, $agora);
        if ($barrado !== null) {
            return $barrado;
        }
        $erros = [];
        $dias = $this->conferencias->dias($pedido->dias, $agora, $erros) ?? [];
        $intervalo = $dias === [] ? null : new Intervalo($dias[0]->inicio, $dias[count($dias) - 1]->fim);
        $this->conferirCampos($pedido, $erros);
        $this->conferencias->ajustar('visita', $pedido->campos, $erros);
        if ($erros !== [] || $intervalo === null) {
            return ResultadoDoPedido::invalido($erros);
        }
        $conflitos = $this->passos->conflitosComAprovadas($intervalo, $pedido->salaId, $dias);
        $parado = $this->passos->pararPelaSala($conflitos, $conta, $enviarMesmoComConflito);
        if ($parado !== null) {
            return $parado;
        }
        $pelaLista = $this->conferencias->contabeisPelaLista($pedido->apoio);
        $dados = $pedido->paraDados($pedido->tipoId, $conta, $this->passos->cienteEm($agora), $pelaLista);
        $id = $this->repositorio->registrar($dados, OrigemVisita::Site);
        // RN-179: o texto de cada "Outro" fica com o pedido e vira sugestão.
        $this->outros->guardar(
            new OrigemDaSugestao('visita', $id),
            [...$pedido->quem->outros->respostas(), ...$pedido->outros->respostas()],
            $agora
        );
        $this->passos->registrarEnvio($conta, $chaveDoEnvio, $agora);
        // RN-62: o pedido do site avisa a administração.
        $this->aviso->avisar($id);

        return ResultadoDoPedido::enviado($id, $conflitos);
    }

    /** @param array<string, string> $erros */
    private function conferirCampos(PedidoDeVisita $pedido, array &$erros): void
    {
        $this->conferirOrganizacoes($pedido, $erros);
        $this->conferirLista($pedido->objetivoId, $pedido->objetivoTexto, 'objetivo', $erros);
        $this->conferirOForms($pedido, $erros);
        if ($pedido->tipoId === null && !$pedido->outros->escolheu('tipo_id')) {
            $erros['tipo_id'] = 'Preencha este campo.';
        }
        $pedido->outros->conferir($erros);
        $this->conferencias->quemPede($pedido->quem, $erros);
        $this->conferencias->apoio($pedido->apoio, $pedido->quem->unidadeId, $erros);
        $this->conferencias->ciencia($pedido->ciente, $erros);
    }

    /**
     * RN-26: origem é escolha fixa; área de interesse, da lista.
     *
     * @param array<string, string> $erros
     */
    private function conferirOForms(PedidoDeVisita $pedido, array &$erros): void
    {
        // RN-201: cada organização é nacional ou internacional.
        $faltando = $pedido->organizacoesDoPedido->procedenciaFaltando();
        if ($faltando || !in_array($pedido->procedencia, self::PROCEDENCIAS, true)) {
            $erros['procedencia'] = 'Marque se cada organização é nacional ou internacional.';
        }
        if ($pedido->areaInteresseId === null && !$pedido->outros->escolheu('area_interesse_id')) {
            $erros['area_interesse_id'] = 'Escolha a área de interesse.';
        }
        $this->conferencias->projetoEIniciativa($pedido->deProjeto, $pedido->projeto, $pedido->iniciativa, $erros);
    }

    /**
     * RN-05: ao menos uma organização, da lista ou digitada; cada nome digitado com até 150 caracteres. RN-181: com
     * "Outra", "Quais organizações?" é obrigatório.
     *
     * @param array<string, string> $erros
     */
    private function conferirOrganizacoes(PedidoDeVisita $pedido, array &$erros): void
    {
        if ($pedido->organizacoesDoPedido->temOutraSemNome()) {
            $erros['organizacoes_texto'] = 'Diga o nome de cada organização marcada como "Outra".';
        } elseif ($pedido->organizacoes === [] && $pedido->organizacoesTexto === []) {
            $erros['organizacoes'] = 'Escolha ao menos uma organização ou "Outra".';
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
