<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Agendacompleta;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\FiltroDaAgenda;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Unidades;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Agenda completa (RN-94, telas 2 e 3 do mockup dos achados 88 a 92): semana ou mês, com filtros, sem login. */
final class HtmlView extends BaseHtmlView
{
    public FiltroDaAgenda $filtro;

    /** @var array<string, list<ItemDaAgenda>> os itens por dia (aaaa-mm-dd) do período */
    public array $porDia = [];

    /** @var list<string> nomes das salas ativas, para o filtro */
    public array $salas = [];

    /** @var list<string> nomes das unidades publicadas, para o filtro */
    public array $unidades = [];

    public string $hoje = '';

    public function display($tpl = null): void
    {
        $centro = CentroComponent::instancia();
        $entrada = Factory::getApplication()->getInput();
        $this->hoje = $centro->relogio()->agora()->format('Y-m-d');
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $entrada->getString('dia', ''));
        $this->filtro = new FiltroDaAgenda(
            $entrada->getCmd('visao', FiltroDaAgenda::SEMANA),
            $dia === false ? new DateTimeImmutable($this->hoje) : $dia,
            trim($entrada->getString('texto', '')),
            trim($entrada->getString('sala', '')),
            trim($entrada->getString('unidade', ''))
        );
        $periodo = $this->filtro->periodo();
        for ($d = $periodo->primeiroDia; $d <= $periodo->ultimoDia; $d = $d->modify('+1 day')) {
            $this->porDia[$d->format('Y-m-d')] = [];
        }
        foreach ($centro->consultarAgendaCompleta()->executar($this->filtro) as $item) {
            $this->porDia[(string) $item->pedaco?->dia->format('Y-m-d')][] = $item;
        }
        $salas = $centro->repositorioDeOpcoes()->ativas(Lista::Salas);
        $this->salas = array_map(static fn ($opcao): string => $opcao->nome, $salas);
        $this->unidades = array_map(static fn (array $unidade): string => $unidade['texto'], Unidades::paraEscolha());
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_AGENDA_COMPLETA_TITULO'));
        parent::display($tpl);
    }
}
