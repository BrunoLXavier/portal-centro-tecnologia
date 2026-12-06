<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DocumentoGerado;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\QuemGera;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\ArquivoParaONavegador;
use Firjan\Component\Centro\Site\Helper\SessaoDosModelos;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * O modelo no site (RN-155, RN-156): baixar o Word do modelo publicado, gerar o PDF preenchido e ver o PDF gerado,
 * só por quem o gerou (a mesma sessão) ou pela conta dona do pedido.
 */
final class ModeloController extends BaseController
{
    public function baixar(): void
    {
        $modelos = CentroComponent::instancia()->modelos();
        $modelo = $modelos->repositorio()->modelo($this->input->getInt('id', 0));
        $caminho = $modelo === null || !$modelo->publicado ? null : $modelos->arquivos()->caminho($modelo->arquivo);
        if ($modelo === null || $caminho === null) {
            throw new RuntimeException(Text::_('COM_CENTRO_MODELO_NAO_ENCONTRADO'), 404);
        }
        ArquivoParaONavegador::enviar($this->aplicacao(), $caminho, ArquivoParaONavegador::WORD, $modelo->nome, true);
    }

    public function gerar(): void
    {
        if (!$this->checkToken('post', false)) {
            $this->responder(['mensagem' => Text::_('JINVALID_TOKEN_NOTICE')], 403);

            return;
        }
        $resultado = CentroComponent::instancia()->modelos()->gerarRascunho()->executar(
            $this->input->post->getInt('modelo', 0),
            $this->valores(),
            self::quem(SessaoDosModelos::conta())
        );
        $this->responder(...$this->resposta($resultado));
    }

    /** RN-158: os valores da vez anterior, para "Corrigir" abrir preenchido; só a conta dona, pedido aberto. */
    public function anteriores(): void
    {
        $conta = SessaoDosModelos::conta();
        $valores = $this->checkToken('post', false) && $conta !== null
            ? CentroComponent::instancia()->modelos()->corrigir()->valores($this->documento(), $conta) : null;
        if ($valores === null) {
            $this->responder(['mensagem' => Text::_('COM_CENTRO_SITE_MODELO_NAO_CORRIGE')], 403);

            return;
        }
        $this->responder(['valores' => $valores]);
    }

    /** RN-158: gera a versão nova e a anexa ao pedido. */
    public function corrigir(): void
    {
        $conta = SessaoDosModelos::conta();
        if (!$this->checkToken('post', false) || $conta === null) {
            $this->responder(['mensagem' => Text::_('COM_CENTRO_SITE_MODELO_NAO_CORRIGE')], 403);

            return;
        }
        $resultado = CentroComponent::instancia()->modelos()->corrigir()->executar(
            $this->documento(),
            $this->valores(),
            self::quem($conta)
        );
        $this->responder(...$this->resposta($resultado));
    }

    private static function quem(?int $conta): QuemGera
    {
        return new QuemGera(SessaoDosModelos::resumo(), $conta, new DateTimeImmutable('now', new DateTimeZone('UTC')));
    }

    private function documento(): int
    {
        return $this->input->post->getInt('documento', 0);
    }

    public function ver(): void
    {
        $modelos = CentroComponent::instancia()->modelos();
        $documento = $modelos->gerados()->documento($this->input->getInt('id', 0));
        $conta = SessaoDosModelos::conta();
        $permitido = $documento !== null && (hash_equals($documento->sessao, SessaoDosModelos::resumo())
            || ($conta !== null && $documento->donoId === $conta));
        $caminho = $permitido ? $modelos->arquivos()->caminho($documento->arquivo) : null;
        $modelo = $permitido ? $modelos->repositorio()->modelo($documento->modeloId) : null;
        if ($caminho === null) {
            throw new RuntimeException(Text::_('COM_CENTRO_MODELO_NAO_ENCONTRADO'), 404);
        }
        ArquivoParaONavegador::enviar(
            $this->aplicacao(),
            $caminho,
            ArquivoParaONavegador::PDF,
            $modelo->nome ?? 'documento',
            true
        );
    }

    /** @return array<string, string> só textos: o resto do POST é descartado */
    private function valores(): array
    {
        $valores = [];
        foreach ((array) $this->input->post->get('valores', [], 'array') as $chave => $valor) {
            if (is_string($chave) && is_scalar($valor)) {
                $valores[$chave] = (string) $valor;
            }
        }

        return $valores;
    }

    /** @return array{0: array<string, mixed>, 1: int} */
    private function resposta(DocumentoGerado $resultado): array
    {
        if ($resultado->gerado()) {
            return [[
                'id' => $resultado->id,
                'paginas' => $resultado->paginas,
                'assinatura' => $resultado->pedeAssinatura,
            ], 200];
        }
        if ($resultado->erros !== []) {
            return [['erros' => $resultado->erros], 422];
        }
        $chave = $resultado->limite ? 'COM_CENTRO_MODELO_JS_LIMITE' : 'COM_CENTRO_MODELO_JS_FALHOU';

        return [['mensagem' => Text::_($chave)], $resultado->limite ? 429 : 503];
    }

    /** @param array<string, mixed> $dados */
    private function responder(array $dados, int $situacao = 200): void
    {
        $app = $this->aplicacao();
        $app->setHeader('Status', (string) $situacao, true);
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->setHeader('Cache-Control', 'no-store', true);
        $app->sendHeaders();
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        $app->close();
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $this->app;
    }
}
