<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** "Corrigir visitantes" (RN-100): quem pode corrigir o pedido nesta sessão e o que volta ao formulário. */
final class VisitantesModel extends BaseDatabaseModel
{
    public const ESTADO_LIBERADO = 'com_centro.visitantes.liberado';
    public const ESTADO_FORMULARIO = 'com_centro.visitantes.formulario';

    /** O dono do pedido, com login, ou quem acertou o código nesta sessão; nos dois casos, antes do fim. */
    public function podeCorrigir(int $numero): bool
    {
        if ($numero <= 0) {
            return false;
        }
        $aplicacao = Factory::getApplication();
        $usuario = $aplicacao->getIdentity();
        $corrigir = CentroComponent::instancia()->visitantes()->corrigir();
        if ($usuario !== null && !$usuario->guest && $corrigir->podePelaConta($numero, (int) $usuario->id)) {
            return true;
        }
        $liberado = $aplicacao instanceof CMSApplication
            ? (int) $aplicacao->getUserState(self::ESTADO_LIBERADO, 0) : 0;

        return $liberado === $numero && $corrigir->aindaAberto($numero);
    }

    /** @return array<string, mixed> o que volta depois de um salvar com erro; lido uma vez */
    public function guardado(): array
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return [];
        }
        $valor = $aplicacao->getUserState(self::ESTADO_FORMULARIO, []);
        $aplicacao->setUserState(self::ESTADO_FORMULARIO, null);

        return is_array($valor) ? $valor : [];
    }
}
