<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Evento;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Model\EventoModel;
use Firjan\Component\Centro\Site\View\Pedido\HtmlView as PedidoHtmlView;

\defined('_JEXEC') or die;

/** "Pedir evento" (tela 5 do mockup dos formulários) e a confirmação; os blocos comuns vêm da visita. */
final class HtmlView extends PedidoHtmlView
{
    protected const VIEW = 'evento';
    protected const TITULO = 'COM_CENTRO_EVENTO_TITULO';
    public const PRAZO = 'COM_CENTRO_EVENTO_PRAZO';
    protected const ESTADO_ENVIADO = EventoModel::ESTADO_ENVIADO;

    /** @var list<Opcao> públicos do evento ativos (RN-27) */
    public array $publicos = [];

    /** @var list<Opcao> necessidades do evento ativas (RN-27) */
    public array $necessidades = [];

    protected function prepararFormulario(): void
    {
        parent::prepararFormulario();
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->publicos = $opcoes->ativas(Lista::PublicosEvento);
        $this->necessidades = $opcoes->ativas(Lista::NecessidadesEvento);
    }
}
