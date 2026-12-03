<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use DomainException;
use Firjan\Component\Centro\Administrator\Dominio\Listas\AcaoSugestao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Tela 21: as três decisões sobre um texto de "Não está na lista" (RN-04). */
final class SugestoesController extends BaseController
{
    public function criar(): void
    {
        $this->resolver(AcaoSugestao::CriarOpcao);
    }

    public function associar(): void
    {
        $this->resolver(AcaoSugestao::Associar);
    }

    public function descartar(): void
    {
        $this->resolver(AcaoSugestao::Descartar);
    }

    private function resolver(AcaoSugestao $acao): void
    {
        $this->checkToken();
        if (!($this->app->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $opcao = $this->input->getInt('opcao_id');
        try {
            CentroComponent::instancia()->resolverSugestao()->executar(
                $this->input->getInt('sugestao_id'),
                $acao,
                $opcao === 0 ? null : $opcao
            );
            $this->setMessage(Text::_('COM_CENTRO_SUGESTAO_' . strtoupper($acao->value)));
        } catch (DomainException $erro) {
            $this->setMessage($erro->getMessage(), 'warning');
        }
        $this->setRedirect(Route::_('index.php?option=com_centro&view=sugestoes', false));
    }
}
