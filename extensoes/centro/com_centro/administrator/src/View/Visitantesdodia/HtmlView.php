<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Visitantesdodia;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteDoDia;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/**
 * RN-102 (tela 7 do mockup da fase 4): os visitantes de um dia, hoje por padrão, com dia anterior, próximo dia,
 * busca e "Imprimir"; o leiaute "imprimir" é a folha do dia, aberta com tmpl=component, sem o menu do painel.
 */
final class HtmlView extends BaseHtmlView
{
    public DateTimeImmutable $dia;

    public DateTimeImmutable $hoje;

    public string $busca = '';

    public string $titulo = '';

    /** @var list<VisitanteDoDia> */
    public array $visitantes = [];

    public function display($tpl = null): void
    {
        $entrada = Factory::getApplication()->getInput();
        $visitantes = CentroComponent::instancia()->visitantes();
        // O dia da recepção é o do prédio; o relógio dá a hora de São Paulo, e o dia segue sem fuso.
        $this->hoje = new DateTimeImmutable($visitantes->relogio()->agora()->format('Y-m-d'));
        $pedido = DateTimeImmutable::createFromFormat('!Y-m-d', $entrada->getString('dia', ''));
        $this->dia = $pedido === false ? $this->hoje : $pedido;
        $this->busca = trim($entrada->getString('busca', ''));
        $this->visitantes = $visitantes->doDia()->executar($this->dia, $this->busca);
        // "Visitantes de quinta, 10 de dezembro": o dia da semana vem com maiúscula do idioma.
        $dia = Formato::dia($this->dia->format('Y-m-d'));
        $dia = mb_strtolower(mb_substr($dia, 0, 1)) . mb_substr($dia, 1);
        $this->titulo = Text::sprintf('COM_CENTRO_VISITANTES_DO_DIA', $dia);
        if ($this->getLayout() !== 'imprimir') {
            ToolbarHelper::title($this->titulo);
            OpcoesDaTela::botao();
        }
        $this->getDocument()->setTitle($this->titulo);
        parent::display($tpl);
    }

    public function endereco(DateTimeImmutable $dia, string $leiaute = ''): string
    {
        $endereco = 'index.php?option=com_centro&view=visitantesdodia&dia=' . $dia->format('Y-m-d');
        if ($this->busca !== '') {
            $endereco .= '&busca=' . rawurlencode($this->busca);
        }

        return $endereco . ($leiaute === '' ? '' : '&layout=' . $leiaute . '&tmpl=component');
    }
}
