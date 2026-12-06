<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Inicio;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\CompromissoDoDia;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\ContarPendentes;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\Pendencia;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * Página Início do painel (RN-163): o que espera a administração, o que acontece hoje no prédio e os atalhos. Cada
 * linha e cada atalho aparecem só para quem abre a tela correspondente.
 */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, Pendencia> por tipo, na ordem de ContarPendentes::TIPOS */
    public array $pendencias = [];

    /** @var list<CompromissoDoDia> */
    public array $hoje = [];

    public bool $mostraHoje = false;

    public string $diaDeHoje = '';

    /** @var list<array{string, string, bool}> texto, endereço e se é o principal */
    public array $atalhos = [];

    public DateTimeImmutable $agora;

    public function display($tpl = null): void
    {
        $usuario = Factory::getApplication()->getIdentity();
        if (!$usuario instanceof User) {
            return;
        }
        $centro = CentroComponent::instancia();
        $painel = $centro->painel();
        $this->agora = $centro->relogio()->agora();
        foreach (ContarPendentes::TIPOS as $tipo) {
            if (PermissoesDasTelas::podeVer($usuario, $tipo)) {
                $this->pendencias[$tipo] = $painel->contarPendentes()->resumo($tipo);
            }
        }
        $visitas = PermissoesDasTelas::podeVer($usuario, 'visitas');
        $avulsos = PermissoesDasTelas::podeVer($usuario, 'visitantesdodia');
        $this->mostraHoje = $visitas || $avulsos;
        $this->hoje = array_values(array_filter(
            $this->mostraHoje ? $painel->hojeNoPredio()->executar() : [],
            static fn (CompromissoDoDia $item): bool => $item->avulso() ? $avulsos : $visitas
        ));
        $dia = Formato::dia($this->agora->format('Y-m-d'));
        $this->diaDeHoje = mb_strtolower(mb_substr($dia, 0, 1)) . mb_substr($dia, 1);
        $this->atalhos = self::atalhos($usuario, $visitas, $avulsos);
        ToolbarHelper::title(Text::_('COM_CENTRO_INICIO'), 'home');
        parent::display($tpl);
    }

    /** "Mais antigo há 3 dias", "desde ontem" ou "desde hoje às 09h10", no relógio do prédio. */
    public function idade(Pendencia $pendencia): string
    {
        if ($pendencia->quantidade === 0 || $pendencia->maisAntigo === null) {
            return Text::_('COM_CENTRO_INICIO_NADA');
        }
        $local = $pendencia->maisAntigo->setTimezone(new DateTimeZone($this->agora->getTimezone()->getName()));
        $dias = (int) (new DateTimeImmutable($local->format('Y-m-d')))
            ->diff(new DateTimeImmutable($this->agora->format('Y-m-d')))->days;

        return match ($dias) {
            0 => Text::sprintf('COM_CENTRO_INICIO_DESDE_HOJE', $local->format('H\hi')),
            1 => Text::_('COM_CENTRO_INICIO_DESDE_ONTEM'),
            default => Text::sprintf('COM_CENTRO_INICIO_HA_DIAS', $dias),
        };
    }

    /** @return list<array{string, string, bool}> */
    private static function atalhos(User $usuario, bool $visitas, bool $avulsos): array
    {
        $atalhos = [];
        if ($visitas) {
            $atalhos[] = ['COM_CENTRO_INICIO_REGISTRAR_VISITA', 'index.php?option=com_centro&task=visita.add', true];
        }
        if ($usuario->authorise('core.create', 'com_content')) {
            $atalhos[] = ['COM_CENTRO_INICIO_NOVA_NOTICIA', 'index.php?option=com_content&task=article.add', false];
        }
        if ($avulsos) {
            $atalhos[] = ['COM_CENTRO_INICIO_NOVO_AVULSO', 'index.php?option=com_centro&view=visitanteavulso', false];
        }

        return $atalhos;
    }
}
