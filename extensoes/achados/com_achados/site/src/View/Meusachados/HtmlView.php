<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Site\View\Meusachados;

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/**
 * Tela 14: os próprios chamados, com filtro por situação, busca por texto, "Ver mais" e o aviso de respostas
 * novas (RF-ACH-02, RN-ACH-10).
 */
final class HtmlView extends BaseHtmlView
{
    public const FILTROS = [
        'todos' => [],
        'abertos' => [EstadoAchado::Aberto],
        'andamento' => [EstadoAchado::EmAnalise, EstadoAchado::Aceito, EstadoAchado::EmDesenvolvimento],
        'encerrados' => [EstadoAchado::Recusado, EstadoAchado::Implantado],
    ];

    /** "Ver mais" traz mais 10 (RF-ACH-02, chamado 38). */
    public const PASSO = 10;
    private const MAXIMO = 500;

    public string $filtro = 'todos';

    public string $busca = '';

    public int $limite = self::PASSO;

    public bool $temMais = false;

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
        $entrada = $aplicacao->getInput();
        $this->busca = mb_substr(trim($entrada->getString('buscar', '')), 0, 100);
        $this->limite = min(self::MAXIMO, max(self::PASSO, $entrada->getInt('ver', self::PASSO)));
        $estados = array_map(static fn (EstadoAchado $estado): string => $estado->value, self::FILTROS[$this->filtro]);
        $consulta = AchadosComponent::instancia()->consulta();
        // Um a mais que o limite só para saber se há "Ver mais".
        $achados = $consulta->doAutor($usuario, $estados, $this->busca, $this->limite + 1);
        $this->temMais = count($achados) > $this->limite;
        $this->achados = array_slice($achados, 0, $this->limite);
        $this->novas = $consulta->novasPorAchado($usuario);
        $this->getDocument()->setTitle(Text::_('COM_ACHADOS_MEUS'));
        parent::display($tpl);
    }
}
