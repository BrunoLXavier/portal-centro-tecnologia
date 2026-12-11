<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarAdministracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;

/**
 * "Pedir evento" pelo site (RN-25, RN-27): os mesmos passos e conferências comuns da visita, os campos do evento e
 * os documentos (RN-49), guardados depois do registro e fora da pasta pública.
 */
final class PedirEvento
{
    private const NOME_MAXIMO = 255;

    private readonly PassosDoEnvio $passos;
    private readonly ConferenciasDoPedido $conferencias;

    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        OpcoesDoPedido $opcoes,
        private readonly AvisarAdministracao $aviso,
        private readonly AnexosDoPedido $anexos,
        private readonly RespostasOutro $outros,
    ) {
        $this->passos = new PassosDoEnvio($repositorio, $limitador);
        $this->conferencias = new ConferenciasDoPedido($opcoes);
    }

    /** @param list<DocumentoDoEnvio> $documentos */
    public function executar(
        PedidoDeEvento $pedido,
        array $documentos,
        ?Conta $conta,
        EnvioDoPedido $envio
    ): ResultadoDoPedido {
        $agora = $this->relogio->agora();
        $barrado = $this->passos->barrar($pedido->caiuNaArmadilha, $conta, $envio->chave, $agora);
        if ($barrado !== null) {
            return $barrado;
        }
        $enviados = !$this->conferencias->aparece('evento', 'documentos') ? [] : array_values(array_filter(
            $documentos,
            static fn (DocumentoDoEnvio $documento): bool => $documento->enviada()
        ));
        $erros = [];
        $dias = $this->conferencias->dias($pedido->dias, $agora, $erros) ?? [];
        $intervalo = $dias === [] ? null : new Intervalo($dias[0]->inicio, $dias[count($dias) - 1]->fim);
        $this->conferirCampos($pedido, $erros);
        $this->conferirDocumentos($enviados, $erros);
        $tamanhos = array_map(static fn (DocumentoDoEnvio $documento): int => $documento->bytes(), $enviados);
        $this->conferencias->ajustar('evento', $pedido->campos, $erros, ['documentos' => $tamanhos]);
        if ($erros !== [] || $intervalo === null) {
            return ResultadoDoPedido::invalido($erros);
        }
        $conflitos = $this->passos->conflitosComAprovadas($intervalo, $pedido->salaId, $dias);
        $parado = $this->passos->pararPelaSala($conflitos, $conta, $envio->mesmoComConflito);
        if ($parado !== null) {
            return $parado;
        }
        $pelaLista = $this->conferencias->contabeisPelaLista($pedido->apoio);
        $dados = $pedido->paraDados($conta, $this->passos->cienteEm($agora), $pelaLista);
        $id = $this->repositorio->registrar($dados, OrigemVisita::Site);
        // RN-179: o texto de cada "Outro" fica com o pedido e vira sugestão.
        $this->outros->guardar(
            new OrigemDaSugestao('evento', $id),
            [...$pedido->quem->outros->respostas(), ...$pedido->outros->respostas()],
            $agora
        );
        foreach ($enviados as $documento) {
            $this->anexos->guardar($id, $documento);
        }
        $this->passos->registrarEnvio($conta, $envio->chave, $agora);
        // RN-62: o pedido do site avisa a administração.
        $this->aviso->avisar($id);

        return ResultadoDoPedido::enviado($id, $conflitos);
    }

    /** @param array<string, string> $erros */
    private function conferirCampos(PedidoDeEvento $pedido, array &$erros): void
    {
        if ($pedido->nome === '' || mb_strlen($pedido->nome) > self::NOME_MAXIMO) {
            $erros['evento_nome'] = 'Diga o nome do evento, com até 255 caracteres.';
        }
        if ($pedido->descricao === '') {
            $erros['evento_descricao'] = 'Conte como vai ser o evento.';
        }
        if ($pedido->cronograma === '') {
            $erros['evento_cronograma'] = 'Informe o cronograma.';
        }
        if ($pedido->publicos === [] && !$pedido->outros->escolheu('publicos')) {
            $erros['publicos'] = 'Marque ao menos um público.';
        }
        $pedido->outros->conferir($erros);
        $this->conferencias->projetoEIniciativa($pedido->deProjeto, $pedido->projeto, $pedido->iniciativa, $erros);
        $this->conferencias->quemPede($pedido->quem, $erros);
        $this->conferencias->apoio($pedido->apoio, $pedido->quem->unidadeId, $erros);
        $this->conferencias->ciencia($pedido->ciente, $erros);
    }

    /**
     * RN-49: até 5 arquivos de até 10 MB, ou o que a configuração mudou (RN-118), pelo tipo real do conteúdo.
     *
     * @param list<DocumentoDoEnvio> $documentos
     * @param array<string, string> $erros
     */
    private function conferirDocumentos(array $documentos, array &$erros): void
    {
        $limites = $this->conferencias->limites('evento', 'documentos');
        $maximo = $limites->arquivos ?? RegraDosDocumentos::MAXIMO_DE_ARQUIVOS;
        $bytes = ($limites->megabytes ?? null) === null ? RegraDosDocumentos::MAXIMO_DE_BYTES
            : $limites->megabytes * RegraDosDocumentos::MEGABYTE;
        if (count($documentos) > $maximo) {
            $erros['documentos'] = "Envie no máximo {$maximo} arquivos.";

            return;
        }
        foreach ($documentos as $documento) {
            $recusa = match (true) {
                $documento->grandeDemais() => RegraDosDocumentos::passaDe($bytes),
                $documento->falhou() => 'não chegou inteiro; tente de novo',
                default => RegraDosDocumentos::recusa($documento->tipoReal(), $documento->bytes(), $bytes),
            };
            if ($recusa !== null) {
                $erros['documentos'] = "O arquivo {$documento->nomeOriginal()} {$recusa}. Escolha os arquivos de novo.";

                return;
            }
        }
    }
}
