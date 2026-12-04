<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Lembrete;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/**
 * RN-54, tela 8 do mockup dos formulários: "Como foi …?" com "Contar como foi", que abre o Enviar notícia já
 * ligado ao pedido, e "Dispensar". Minha área (na barra) e Minhas visitas mostram os mesmos lembretes.
 */
final class Lembretes
{
    /** @return list<Lembrete> os da conta que entrou; nenhum sem login */
    public static function daContaAtual(): array
    {
        $usuario = Factory::getApplication()->getIdentity();
        if ($usuario === null || $usuario->guest) {
            return [];
        }

        return CentroComponent::instancia()->lembretesDeContar()->daConta((int) $usuario->id);
    }

    public static function pergunta(Lembrete $lembrete): string
    {
        $evento = $lembrete->natureza === NaturezaPedido::Evento;
        $chave = $evento ? 'COM_CENTRO_LEMBRETE_EVENTO' : 'COM_CENTRO_LEMBRETE_VISITA';

        return Text::sprintf($chave, $lembrete->titulo);
    }

    public static function contar(Lembrete $lembrete): string
    {
        return Route::_('index.php?option=com_centro&view=noticia&sobre=pedido&visita=' . $lembrete->visitaId);
    }

    /** O cartão com os dois botões; "Dispensar" envia o pedido com o token (CSRF) e volta para a página. */
    public static function cartao(Lembrete $lembrete): string
    {
        $dispensar = Route::_('index.php?option=com_centro&task=lembrete.dispensar');
        $dia = Formato::dia($lembrete->realizadaEm->format('Y-m-d'));
        $realizada = Text::sprintf('COM_CENTRO_LEMBRETE_REALIZADA', mb_strtolower($dia));

        return '<div class="card card-body mb-2 centro-lembrete"><div class="fw-medium">'
            . htmlspecialchars(self::pergunta($lembrete)) . '</div><div class="small">' . htmlspecialchars($realizada)
            . '</div><div class="d-flex gap-2 align-items-center mt-2"><a class="btn btn-primary btn-sm" href="'
            . self::contar($lembrete) . '">' . Text::_('COM_CENTRO_LEMBRETE_CONTAR') . '</a><form action="'
            . $dispensar . '" method="post"><input type="hidden" name="visita" value="' . $lembrete->visitaId . '">'
            . '<button type="submit" class="btn btn-link btn-sm">' . Text::_('COM_CENTRO_LEMBRETE_DISPENSAR')
            . '</button>' . HTMLHelper::_('form.token') . '</form></div></div>';
    }
}
