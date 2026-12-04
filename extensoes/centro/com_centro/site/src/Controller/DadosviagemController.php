<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\DadosParaViagem;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\SecaoDadosDeViagem;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** RN-113: grava ou apaga os "Dados para viagem" da conta que entrou, com o token CSRF do Joomla. */
final class DadosviagemController extends BaseController
{
    public function salvar(): void
    {
        $this->checkToken();
        $campos = $this->input->post->get('viagem', [], 'array');
        $erros = CentroComponent::instancia()->administrativo()->dadosDeViagem()->guardar(
            $this->contaId(),
            DadosParaViagem::doFormulario(is_array($campos) ? $campos : [])
        );
        if ($erros !== [] && $this->app instanceof CMSApplication) {
            $this->app->setUserState(SecaoDadosDeViagem::ESTADO, $erros);
        }
        $this->voltar($erros === [] ? 'COM_CENTRO_VIAGEM_GRAVADOS' : 'COM_CENTRO_PEDIDO_REVISE', $erros === []);
    }

    public function apagar(): void
    {
        $this->checkToken();
        CentroComponent::instancia()->administrativo()->dadosDeViagem()->apagar($this->contaId());
        $this->voltar('COM_CENTRO_VIAGEM_APAGADOS', true);
    }

    private function contaId(): int
    {
        $usuario = $this->app->getIdentity();
        if ($usuario === null || $usuario->guest) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return (int) $usuario->id;
    }

    private function voltar(string $mensagem, bool $deuCerto): void
    {
        $this->setRedirect(
            Route::_('index.php?option=com_users&view=profile', false),
            Text::_($mensagem),
            $deuCerto ? 'message' : 'error'
        );
    }
}
