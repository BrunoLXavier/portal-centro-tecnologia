<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarAdministracao;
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
        $enviados = array_values(array_filter(
            $documentos,
            static fn (DocumentoDoEnvio $documento): bool => $documento->enviada()
        ));
        $erros = [];
        $intervalo = $this->conferencias->periodo($pedido->inicioEm, $pedido->fimEm, $agora, $erros);
        $this->conferirCampos($pedido, $erros);
        $this->conferirDocumentos($enviados, $erros);
        if ($erros !== [] || $intervalo === null) {
            return ResultadoDoPedido::invalido($erros);
        }
        $conflitos = $this->passos->conflitosComAprovadas($intervalo, $pedido->salaId);
        $parado = $this->passos->pararPelaSala($conflitos, $conta, $envio->mesmoComConflito);
        if ($parado !== null) {
            return $parado;
        }
        $dados = $pedido->paraDados($conta, $this->passos->cienteEm($agora));
        $id = $this->repositorio->registrar($dados, OrigemVisita::Site);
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
        if ($pedido->publicos === []) {
            $erros['publicos'] = 'Marque ao menos um público.';
        }
        $this->conferencias->projetoEIniciativa($pedido->deProjeto, $pedido->projeto, $pedido->iniciativa, $erros);
        $this->conferencias->quemPede($pedido->quem, $erros);
        $this->conferencias->apoio($pedido->apoio, $erros);
        $this->conferencias->ciencia($pedido->ciente, $erros);
    }

    /**
     * RN-49: até 5 arquivos de até 10 MB, pelo tipo real do conteúdo.
     *
     * @param list<DocumentoDoEnvio> $documentos
     * @param array<string, string> $erros
     */
    private function conferirDocumentos(array $documentos, array &$erros): void
    {
        if (count($documentos) > RegraDosDocumentos::MAXIMO_DE_ARQUIVOS) {
            $erros['documentos'] = 'Envie no máximo 5 arquivos.';

            return;
        }
        foreach ($documentos as $documento) {
            $recusa = match (true) {
                $documento->grandeDemais() => 'passa de 10 MB',
                $documento->falhou() => 'não chegou inteiro; tente de novo',
                default => RegraDosDocumentos::recusa($documento->tipoReal(), $documento->bytes()),
            };
            if ($recusa !== null) {
                $erros['documentos'] = "O arquivo {$documento->nomeOriginal()} {$recusa}. Escolha os arquivos de novo.";

                return;
            }
        }
    }
}
