<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Controller;

use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/**
 * A única saída das capturas (RN-ACH-12): o autor vê as próprias e quem tem "Gerir achados" vê todas; os demais
 * recebem 403. Usada pelo painel e pelo site.
 */
trait EntregaDaCaptura
{
    public function exibir(): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return;
        }
        $usuario = $aplicacao->getIdentity();
        $achado = AchadosComponent::instancia()->consulta()->achado($aplicacao->getInput()->getInt('id'));
        $pode = $usuario !== null && !$usuario->guest && $achado !== null
            && ((int) $achado->autor_id === (int) $usuario->id || $usuario->authorise('achados.gerir', 'com_achados'));
        $conteudo = $pode && $achado->imagem !== null
            ? AchadosComponent::instancia()->armazem()->ler((string) $achado->imagem) : null;
        if (!$pode || $conteudo === null) {
            http_response_code($pode ? 404 : 403);
            $aplicacao->close();
        }
        $tipo = str_ends_with((string) $achado->imagem, '.png') ? 'image/png' : 'image/jpeg';
        $aplicacao->setHeader('Content-Type', $tipo);
        $aplicacao->setHeader('Cache-Control', 'private, no-store');
        $aplicacao->setHeader('X-Content-Type-Options', 'nosniff');
        $aplicacao->sendHeaders();
        echo $conteudo;
        $aplicacao->close();
    }
}
