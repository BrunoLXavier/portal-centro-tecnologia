<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarSeguranca;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\RegraDoDeAcordo;

/**
 * "Pedir acesso" (RN-85 a RN-91): aberto a todos, com a armadilha e o limite de envios sem login de RN-23, grava o
 * pedido como "recebido", com o CPF cifrado e os arquivos do de acordo, e devolve o número.
 */
final class PedirAcesso
{
    public function __construct(
        private readonly GuardaDoAcesso $guarda,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly AvisarSeguranca $aviso,
    ) {
    }

    /** RN-90: sem a chave da cifra, a página fica fora do ar. */
    public function disponivel(): bool
    {
        return $this->guarda->disponivel();
    }

    /** @param list<DocumentoDoEnvio> $documentos os escolhidos no campo do de acordo */
    public function executar(
        PedidoDeAcesso $pedido,
        array $documentos,
        ?Conta $conta,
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
        $opcoes = $this->guarda->listas->opcoes();
        $erros = $pedido->erros($opcoes);
        $enviados = array_values(array_filter($documentos, static fn (DocumentoDoEnvio $d): bool => $d->enviada()));
        $pede = $opcoes->pedeBiosseguranca($pedido->areaRestritaId);
        $erroDosArquivos = $pede ? self::erroDosArquivos($enviados) : null;
        if ($erroDosArquivos !== null) {
            $erros['de_acordo'] = $erroDosArquivos;
        }
        if ($erros !== []) {
            return ResultadoDoPedido::invalido($erros);
        }
        $guardar = $pede ? $enviados : [];
        $numero = $this->guarda->gravar($pedido, $guardar, $conta?->id, $agora);
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }
        $this->aviso->avisar($numero, $pedido);

        return ResultadoDoPedido::enviado($numero, []);
    }

    /** @param list<DocumentoDoEnvio> $documentos */
    private static function erroDosArquivos(array $documentos): ?string
    {
        if ($documentos === []) {
            return 'Anexe o de acordo do gestor e do especialista de segurança de processo.';
        }
        if (count($documentos) > RegraDoDeAcordo::MAXIMO_DE_ARQUIVOS) {
            return 'Envie no máximo 5 arquivos.';
        }
        foreach ($documentos as $documento) {
            $recusa = match (true) {
                $documento->grandeDemais() => 'passa de 10 MB',
                $documento->falhou() => 'não chegou inteiro; tente de novo',
                default => RegraDoDeAcordo::recusa($documento->tipoReal(), $documento->bytes()),
            };
            if ($recusa !== null) {
                return "O arquivo {$documento->nomeOriginal()} {$recusa}. Escolha os arquivos de novo.";
            }
        }

        return null;
    }
}
