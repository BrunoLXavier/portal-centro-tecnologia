<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Site\View\Meusachados;

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Tela 14: os próprios chamados, com filtro por situação e o aviso de respostas novas (RF-ACH-02, RN-ACH-10). */
final class HtmlView extends BaseHtmlView
{
    public const FILTROS = [
        'todos' => [],
        'abertos' => [EstadoAchado::Aberto],
        'andamento' => [EstadoAchado::EmAnalise, EstadoAchado::Aceito, EstadoAchado::EmDesenvolvimento],
        'encerrados' => [EstadoAchado::Recusado, EstadoAchado::Implantado],
    ];

    public string $filtro = 'todos';

    /** @var list<object> */
    public array $achados = [];

    /** @var array<int, int> */
    public array $novas = [];

    public function display($tpl = null): void
    {
        $aplicacao = Factory::getApplication();
        $usuario = (int) $aplicacao->getIdentity()?->id;
        $aplicacao->getLanguage()->load('com_achados', JPATH_ADMINISTRATOR . '/components/com_achados');
        $filtro = $aplicacao->getInput()->getCmd('filtro', 'todos');
        $this->filtro = isset(self::FILTROS[$filtro]) ? $filtro : 'todos';
        $estados = array_map(static fn (EstadoAchado $estado): string => $estado->value, self::FILTROS[$this->filtro]);
        $consulta = AchadosComponent::instancia()->consulta();
        $this->achados = $consulta->doAutor($usuario, $estados);
        $this->novas = $consulta->novasPorAchado($usuario);
        $this->getDocument()->setTitle(Text::_('COM_ACHADOS_MEUS'));
        parent::display($tpl);
    }
}
