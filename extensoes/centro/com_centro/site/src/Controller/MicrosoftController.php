<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\FalhaNaEntrada;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\PedidoDeEntrada;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\SituacaoDaEntrada;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\EntradaNaSessao;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * "Entrar com a conta da Firjan" (RN-173 a RN-178, ADR 0014): `task=microsoft.entrar` leva à Microsoft com o que a
 * volta vai conferir guardado na sessão; `task=microsoft.retorno` confere, acha ou cria a conta e abre a sessão.
 */
final class MicrosoftController extends BaseController
{
    private const SESSAO = 'centro.entrada_microsoft';

    /** RN-197: a caixa "Permanecer conectado" vale na volta da Microsoft. */
    private const LEMBRAR = 'centro.entrada_lembrar';

    public function entrar(): void
    {
        $provedor = CentroComponent::instancia()->contas()->provedor();
        if (!$provedor->configurado() || !$this->app->getIdentity()->guest) {
            $this->setRedirect(self::telaDeEntrar());

            return;
        }
        $pedido = PedidoDeEntrada::novo();
        $this->aplicacao()->getSession()->set(self::SESSAO, $pedido->paraSessao());
        $this->aplicacao()->getSession()->set(self::LEMBRAR, $this->input->getBool('lembrar', false));
        $this->setRedirect($provedor->enderecoDeEntrada($pedido, self::enderecoDeRetorno()));
    }

    public function retorno(): void
    {
        $sessao = $this->aplicacao()->getSession();
        $guardado = $sessao->get(self::SESSAO, []);
        $sessao->remove(self::SESSAO);
        $lembrar = (bool) $sessao->get(self::LEMBRAR, false);
        $sessao->remove(self::LEMBRAR);
        $pedido = PedidoDeEntrada::daSessao(is_array($guardado) ? $guardado : []);
        $contas = CentroComponent::instancia()->contas();
        try {
            if ($pedido === null || !$pedido->confere($this->input->getString('state', ''))) {
                throw new FalhaNaEntrada('A volta da Microsoft não corresponde a uma ida deste navegador (state).');
            }
            $erro = $this->input->getString('error', '');
            if ($erro !== '') {
                throw new FalhaNaEntrada('A Microsoft não autorizou a entrada (' . $erro . ').');
            }
            $retorno = self::enderecoDeRetorno();
            $identidade = $contas->provedor()->identidade($this->input->getString('code', ''), $pedido, $retorno);
            $resultado = $contas->entrar()->executar($identidade);
        } catch (\Throwable $falha) {
            $this->recusar('COM_CENTRO_MICROSOFT_FALHA', $falha->getMessage());

            return;
        }
        if ($resultado->situacao === SituacaoDaEntrada::ForaDaFirjan) {
            $this->recusar('COM_CENTRO_MICROSOFT_FORA', 'Conta fora do diretório ou do domínio da Firjan.');

            return;
        }
        $abriu = $resultado->situacao === SituacaoDaEntrada::Entrou
            && EntradaNaSessao::abrir($this->aplicacao(), $resultado->conta, $lembrar);
        if (!$abriu) {
            $this->recusar('COM_CENTRO_MICROSOFT_FALHA', 'Conta do site recusada (bloqueada ou de outro oid).');

            return;
        }
        $this->aplicacao()->setUserState('users.login.form.data', []);
        $this->setRedirect($this->destino());
    }

    /** O endereço que a Microsoft chama de volta; é o mesmo cadastrado no aplicativo do Entra (ADR 0014). */
    public static function enderecoDeRetorno(): string
    {
        return Uri::root() . 'index.php?option=com_centro&task=microsoft.retorno';
    }

    private function recusar(string $mensagem, string $motivo): void
    {
        Log::add('Entrar com a Microsoft: ' . $motivo, Log::WARNING, 'centro-entrada');
        $this->app->enqueueMessage(Text::_($mensagem), 'error');
        $this->setRedirect(self::telaDeEntrar());
    }

    /** Para onde o item de menu Entrar manda depois de entrar (hoje, Minha conta). */
    private function destino(): string
    {
        $item = $this->aplicacao()->getMenu()->getItems('link', 'index.php?option=com_users&view=login', true);
        $destino = is_object($item) ? (int) $item->getParams()->get('login_redirect_menuitem', 0) : 0;

        return Route::_($destino > 0 ? 'index.php?Itemid=' . $destino : 'index.php', false);
    }

    /** No site, o app do controlador é sempre o SiteApplication. */
    private function aplicacao(): SiteApplication
    {
        if (!$this->app instanceof SiteApplication) {
            throw new \LogicException('Entrar com a Microsoft só existe no site.');
        }

        return $this->app;
    }

    private static function telaDeEntrar(): string
    {
        return Route::_('index.php?option=com_users&view=login', false);
    }
}
