<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ConversaoFalhou;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DadosDoModelo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\ArquivoParaONavegador;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** RF-74: a ficha do modelo (salvar, testar, baixar o Word), com a permissão das listas de opções. */
final class ModeloController extends BaseController
{
    public const ESTADO = 'com_centro.edit.modelo.data';
    private const LISTA = 'index.php?option=com_centro&view=modelos';

    public function add(): void
    {
        $this->exigirPermissao();
        $this->aplicacao()->setUserState(self::ESTADO, null);
        $this->setRedirect(Route::_('index.php?option=com_centro&view=modelo&layout=edit', false));
    }

    public function edit(): void
    {
        $this->exigirPermissao();
        $this->aplicacao()->setUserState(self::ESTADO, null);
        $this->setRedirect(Route::_($this->ficha($this->input->getInt('id', 0)), false));
    }

    public function cancel(): void
    {
        $this->aplicacao()->setUserState(self::ESTADO, null);
        $this->setRedirect(Route::_(self::LISTA, false));
    }

    public function apply(): void
    {
        $this->salvar(false);
    }

    public function save(): void
    {
        $this->salvar(true);
    }

    /** RF-74: o PDF com os valores de exemplo, sem guardar nada. */
    public function testar(): void
    {
        $this->checkToken();
        $this->exigirPermissao();
        $id = $this->input->getInt('id', 0);
        $modelos = CentroComponent::instancia()->modelos();
        $modelo = $modelos->repositorio()->modelo($id);
        try {
            if ($modelo === null) {
                throw new ConversaoFalhou('Modelo não encontrado.');
            }
            $pdf = $modelos->gerar()->exemplo($modelo);
        } catch (ConversaoFalhou) {
            $this->setRedirect(Route::_($this->ficha($id), false), Text::_('COM_CENTRO_MODELO_TESTAR_FALHOU'), 'error');

            return;
        }
        $nome = $modelo->nome . ' (teste)';
        ArquivoParaONavegador::enviar($this->aplicacao(), $pdf, ArquivoParaONavegador::PDF, $nome);
    }

    public function baixar(): void
    {
        $this->checkToken('get');
        $this->exigirPermissao();
        $modelos = CentroComponent::instancia()->modelos();
        $modelo = $modelos->repositorio()->modelo($this->input->getInt('id', 0));
        $caminho = $modelo === null ? null : $modelos->arquivos()->caminho($modelo->arquivo);
        if ($modelo === null || $caminho === null) {
            throw new RuntimeException(Text::_('COM_CENTRO_DOCUMENTO_NAO_ENCONTRADO'), 404);
        }
        ArquivoParaONavegador::enviar($this->aplicacao(), $caminho, ArquivoParaONavegador::WORD, $modelo->nome, true);
    }

    private function salvar(bool $fechar): void
    {
        $this->checkToken();
        $this->exigirPermissao();
        $dados = $this->input->post->get('jform', [], 'array');
        $dados = is_array($dados) ? $dados : [];
        $resultado = CentroComponent::instancia()->modelos()->salvar()->executar(
            $this->dados($dados),
            CentroComponent::instancia()->relogio()->agora()
        );
        if ($resultado->erros !== []) {
            $this->aplicacao()->setUserState(self::ESTADO, $dados + ['_erros' => $resultado->erros]);
            $this->setRedirect(
                Route::_($this->ficha((int) ($dados['id'] ?? 0)), false),
                implode(' ', $resultado->erros),
                'error'
            );

            return;
        }
        $this->aplicacao()->setUserState(self::ESTADO, null);
        $this->avisar($resultado->achados, $resultado->aConfigurar);
        $destino = $fechar ? self::LISTA : $this->ficha($resultado->id);
        $this->setRedirect(Route::_($destino, false));
    }

    /** @param list<string> $aConfigurar */
    private function avisar(int $achados, array $aConfigurar): void
    {
        $this->app->enqueueMessage(Text::_('COM_CENTRO_MODELO_SALVO'), 'success');
        if ($achados >= 0) {
            $this->app->enqueueMessage(Text::plural('COM_CENTRO_MODELO_N_MARCADORES', $achados), 'info');
        }
        if ($aConfigurar !== []) {
            $marcadores = '{{' . implode('}}, {{', $aConfigurar) . '}}';
            $this->app->enqueueMessage(Text::sprintf('COM_CENTRO_MODELO_NAO_PUBLICADO', $marcadores), 'warning');
        }
    }

    /** @param array<string, mixed> $dados */
    private function dados(array $dados): DadosDoModelo
    {
        [$formulario, $campo] = array_pad(explode('|', (string) ($dados['campo'] ?? ''), 2), 2, '');
        $marcadores = is_array($dados['marcadores'] ?? null) ? $dados['marcadores'] : [];

        return new DadosDoModelo(
            (int) ($dados['id'] ?? 0),
            (string) ($dados['nome'] ?? ''),
            $formulario,
            $campo,
            ($dados['pede_assinatura'] ?? '0') === '1',
            ($dados['publicado'] ?? '0') === '1',
            array_map(static fn ($m): array => is_array($m) ? array_map('strval', $m) : [], $marcadores),
            $this->wordEnviado()
        );
    }

    /** O caminho temporário do Word enviado agora; null sem envio ou com erro no envio. */
    private function wordEnviado(): ?string
    {
        $arquivos = $this->input->files->get('jform', [], 'array');
        $word = is_array($arquivos) ? ($arquivos['word'] ?? null) : null;
        if (!is_array($word) || ($word['error'] ?? 4) !== 0) {
            return null;
        }
        $caminho = (string) ($word['tmp_name'] ?? '');

        return is_uploaded_file($caminho) ? $caminho : null;
    }

    private function ficha(int $id): string
    {
        return 'index.php?option=com_centro&view=modelo&layout=edit' . ($id > 0 ? '&id=' . $id : '');
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $this->app;
    }

    private function exigirPermissao(): void
    {
        if (!($this->app->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
