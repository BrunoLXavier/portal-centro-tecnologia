<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** RN-106: grava os textos breves dos tipos, só para quem gere as listas, com o token CSRF do Joomla. */
final class TiposadministrativosController extends BaseController
{
    public function salvar(): void
    {
        $this->checkToken();
        if (!($this->app->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $textos = $this->input->post->get('textos', [], 'array');
        $repositorio = CentroComponent::instancia()->administrativo()->textos();
        foreach (TipoAdministrativo::cases() as $tipo) {
            $valor = is_array($textos) ? ($textos[$tipo->value] ?? '') : '';
            $texto = is_scalar($valor) ? (string) $valor : '';
            $repositorio->gravar($tipo, $texto);
        }
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=tiposadministrativos', false),
            Text::_('COM_CENTRO_ADM_TIPOS_GRAVADOS')
        );
    }
}
