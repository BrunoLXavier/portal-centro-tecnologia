<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Administrator\Infra\Visitas\DocumentoEnviado;
use Firjan\Component\Centro\Site\Model\AcessoModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** "Pedir acesso": recebe o pedido e o de acordo, com o token CSRF do Joomla, de quem entrou ou não (RN-85). */
final class AcessoController extends BaseController
{
    use ComDocumentosGerados;

    private const CAMPO_DO_MODELO = 'biosseguranca.de_acordo';

    public function enviar(): void
    {
        $this->checkToken();
        $pedir = CentroComponent::instancia()->acesso()->pedir();
        if (!$pedir->disponivel()) {
            // RN-90: sem a chave, nada é gravado; a mensagem nunca leva o que a pessoa digitou.
            Log::add('Pedido de acesso recusado: o site está sem CENTRO_CHAVE_CIFRA.', Log::ERROR, 'com_centro');
            $this->setRedirect(Route::_('index.php?option=com_centro&view=acesso', false));

            return;
        }
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = is_array($bruto) ? $bruto : [];
        $arquivos = (array) $this->input->files->get('jform', [], 'raw');
        $documentos = DocumentoEnviado::doCampo((array) ($arquivos['de_acordo'] ?? []));
        $pedido = new PedidoDeAcesso($dados);
        $conta = $this->conta();
        $gerados = $this->documentosGerados(FimDoPedido::ACESSO);
        $comGerados = self::comGerados($documentos, $gerados, self::CAMPO_DO_MODELO);
        $resultado = $pedir->executar($pedido, $comGerados, $conta, $this->chaveDoEnvio());
        if ($resultado->foiEnviado()) {
            $this->prenderGerados(FimDoPedido::ACESSO, $gerados, (int) $resultado->id, $conta?->id);
            $this->aplicacao()->setUserState(AcessoModel::ESTADO_FORMULARIO, null);
            $this->aplicacao()->setUserState(AcessoModel::ESTADO_ENVIADO, [
                'numero' => $resultado->id,
                'recebe_nome' => $pedido->recebeNome,
                'com_conta' => $conta !== null,
            ]);
            $this->setRedirect(Route::_('index.php?option=com_centro&view=acesso&layout=enviado', false));

            return;
        }
        $this->app->enqueueMessage(
            Text::_($resultado->foiBloqueado() ? 'COM_CENTRO_PEDIDO_BLOQUEADO' : 'COM_CENTRO_PEDIDO_REVISE'),
            $resultado->foiBloqueado() ? 'warning' : 'error'
        );
        // ADR 0007: o CPF não volta pela sessão; a pessoa digita de novo.
        unset($dados[PedidoDeAcesso::ARMADILHA], $dados['cpf']);
        $erros = $resultado->erros;
        $escolheu = array_filter($documentos, static fn (DocumentoEnviado $documento): bool => $documento->enviada());
        if ($escolheu !== [] && !isset($erros['de_acordo'])) {
            $erros['de_acordo'] = Text::_('COM_CENTRO_SITE_ACESSO_ESCOLHA_DE_NOVO');
        }
        $this->devolverGerados(FimDoPedido::ACESSO, $gerados);
        $this->aplicacao()->setUserState(AcessoModel::ESTADO_FORMULARIO, ['dados' => $dados, 'erros' => $erros]);
        $this->setRedirect(Route::_('index.php?option=com_centro&view=acesso', false));
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('O pedido só vale no site.');
        }

        return $this->app;
    }

    private function conta(): ?Conta
    {
        $usuario = $this->app->getIdentity();

        return $usuario === null || $usuario->guest ? null : new Conta((int) $usuario->id);
    }

    /** Mesma chave do pedido de visita: IP somado ao cookie do navegador, embaralhados (RN-23). */
    private function chaveDoEnvio(): string
    {
        return ChaveDoEnvio::calcular(
            $this->input->server->getString('REMOTE_ADDR', ''),
            $this->input->cookie->getString(ChaveDoEnvio::COOKIE, ''),
            (string) $this->app->get('secret')
        );
    }
}
