<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Site\Controller;

use Blx\Component\Achados\Administrator\Controller\RegistroPeloNavegador;
use Blx\Component\Achados\Administrator\Dominio\RegistroInvalido;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use DateTimeImmutable;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Registro pelo botão e comentário do autor, a qualquer momento, sem mudar o estado (RN-ACH-09). */
final class AchadoController extends BaseController
{
    use RegistroPeloNavegador;

    public function comentar(): void
    {
        $this->checkToken();
        $id = $this->input->getInt('id');
        $usuario = $this->app->getIdentity();
        $achado = AchadosComponent::instancia()->consulta()->achado($id);
        $this->app->getLanguage()->load('com_achados', JPATH_ADMINISTRATOR . '/components/com_achados');
        $autor = $usuario !== null && !$usuario->guest && (int) $achado?->autor_id === (int) $usuario->id;
        if (!$autor) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        try {
            AchadosComponent::instancia()->comentar()
                ->executar($id, (int) $usuario->id, $this->input->getString('comentario', ''), new DateTimeImmutable());
        } catch (RegistroInvalido $erro) {
            $this->setMessage(Text::_('COM_ACHADOS_ERRO_' . strtoupper($erro->getMessage())), 'error');
        }
        $this->setRedirect(Route::_('index.php?option=com_achados&view=achado&id=' . $id, false));
    }
}
