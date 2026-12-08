<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarSeguranca;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjusteDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirAcesso as Catalogo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\RegraDoDeAcordo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;

/**
 * "Pedir acesso" (RN-85 a RN-91): aberto a todos, com a armadilha e o limite de envios sem login de RN-23, grava o
 * pedido como "recebido", com o CPF cifrado e os arquivos do de acordo, e devolve o número. Segue a configuração do
 * formulário (RN-114, RN-120): o campo desligado não grava, nem forjado; CPF e cifra não mudam.
 */
final class PedirAcesso
{
    public function __construct(
        private readonly GuardaDoAcesso $guarda,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly AvisarSeguranca $aviso,
        private readonly ?ConsultarConfiguracao $configuracao = null,
        private readonly ?RespostasOutro $outros = null,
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
        $ajuste = AjusteDoEnvio::de($this->configuracao, Catalogo::CHAVE);
        $pedido = new PedidoDeAcesso($ajuste->semDesligados($pedido->campos));
        $opcoes = $this->guarda->listas->opcoes();
        $enviados = self::anexos($documentos, $ajuste);
        $pede = $opcoes->pedeBiosseguranca($pedido->areaRestritaId);
        $erros = $pedido->erros($opcoes);
        $erroDosArquivos = $pede ? self::erroDosArquivos($enviados, $ajuste) : null;
        if ($erroDosArquivos !== null) {
            $erros['de_acordo'] = $erroDosArquivos;
        }
        $tamanhos = array_map(static fn (DocumentoDoEnvio $d): int => $d->bytes(), $enviados);
        $erros = $ajuste->erros($erros, $pedido->campos, ['de_acordo' => $tamanhos], self::fechados($pedido, $pede));
        if ($erros !== []) {
            return ResultadoDoPedido::invalido($erros);
        }
        $guardar = $pede ? $enviados : [];
        $numero = $this->guarda->gravar($pedido, $guardar, $conta?->id, $agora);
        // RN-179: o texto de cada "Outro" fica com o pedido e vira sugestão.
        $this->outros?->guardar(new OrigemDaSugestao(Catalogo::CHAVE, $numero), [
            ...$pedido->solicitante->outros->respostas(),
            ...$pedido->outros->respostas(),
        ], $agora);
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }
        $this->aviso->avisar($numero, $pedido);

        return ResultadoDoPedido::enviado($numero, []);
    }

    /**
     * RN-89: até 5 arquivos de até 10 MB, ou o que a configuração mudou (RN-118), pelo tipo real do conteúdo.
     *
     * @param list<DocumentoDoEnvio> $documentos
     */
    private static function erroDosArquivos(array $documentos, AjusteDoEnvio $ajuste): ?string
    {
        if ($documentos === []) {
            return 'Anexe o de acordo do gestor e do especialista de segurança de processo.';
        }
        [$maximo, $bytes] = self::limites($ajuste);
        if (count($documentos) > $maximo) {
            return "Envie no máximo {$maximo} arquivos.";
        }
        foreach ($documentos as $documento) {
            $recusa = match (true) {
                $documento->grandeDemais() => RegraDoDeAcordo::passaDe($bytes),
                $documento->falhou() => 'não chegou inteiro; tente de novo',
                default => RegraDoDeAcordo::recusa($documento->tipoReal(), $documento->bytes(), $bytes),
            };
            if ($recusa !== null) {
                return "O arquivo {$documento->nomeOriginal()} {$recusa}. Escolha os arquivos de novo.";
            }
        }

        return null;
    }

    /**
     * Os arquivos que chegaram; com o de acordo desligado, nenhum se guarda, nem forjado (foco 3).
     *
     * @param list<DocumentoDoEnvio> $documentos
     * @return list<DocumentoDoEnvio>
     */
    private static function anexos(array $documentos, AjusteDoEnvio $ajuste): array
    {
        if (!$ajuste->aparece('de_acordo')) {
            return [];
        }

        return array_values(array_filter($documentos, static fn (DocumentoDoEnvio $d): bool => $d->enviada()));
    }

    /**
     * Os campos que as regras do formulário fecharam: quem recebe com "É para mim" (RN-86) e a biossegurança sem
     * área que a pede (RN-89).
     *
     * @return list<string>
     */
    private static function fechados(PedidoDeAcesso $pedido, bool $pedeBiosseguranca): array
    {
        $fechados = $pedido->paraMim ? ['recebe_nome', 'recebe_telefone'] : [];

        return $pedeBiosseguranca ? $fechados : [...$fechados, 'treinamento', 'de_acordo'];
    }

    /** @return array{int, int} quantos arquivos e quantos bytes por arquivo, pela configuração ou o padrão */
    private static function limites(AjusteDoEnvio $ajuste): array
    {
        $limites = $ajuste->limites('de_acordo');
        $megabytes = $limites?->megabytes;

        return [
            $limites->arquivos ?? RegraDoDeAcordo::MAXIMO_DE_ARQUIVOS,
            $megabytes === null ? RegraDoDeAcordo::MAXIMO_DE_BYTES : $megabytes * RegraDoDeAcordo::MEGABYTE,
        ];
    }
}
