<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\Application\SessionAwareWebApplicationInterface;
use Joomla\CMS\Factory;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-156: o PDF gerado fica preso à sessão até o envio. A chave é aleatória e guardada na sessão (o id da sessão muda
 * ao entrar); no banco vai só o resumo dela.
 */
final class SessaoDosModelos
{
    private const CHAVE = 'com_centro.modelos.sessao';

    public static function resumo(): string
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof SessionAwareWebApplicationInterface) {
            throw new RuntimeException('Sem sessão, não há como prender o documento a quem o gerou.', 403);
        }
        $sessao = $aplicacao->getSession();
        $chave = (string) $sessao->get(self::CHAVE, '');
        if (strlen($chave) !== 64) {
            $chave = bin2hex(random_bytes(32));
            $sessao->set(self::CHAVE, $chave);
        }

        return hash('sha256', $chave);
    }

    /** A conta de quem está no site; null sem login. */
    public static function conta(): ?int
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario === null || $usuario->guest ? null : (int) $usuario->id;
    }
}
