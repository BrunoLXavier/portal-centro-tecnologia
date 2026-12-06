<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\Application\SessionAwareWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\Session\SessionInterface;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-156: o PDF gerado fica preso à sessão até o envio. A chave é aleatória e guardada na sessão (o id da sessão muda
 * ao entrar); no banco vai só o resumo dela.
 */
final class SessaoDosModelos
{
    private const CHAVE = 'com_centro.modelos.sessao';
    private const DEVOLVIDOS = 'com_centro.modelos.devolvidos';

    public static function resumo(): string
    {
        $sessao = self::sessao();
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

    /**
     * Os gerados que estavam no envio recusado, para voltarem ao campo; vazio limpa.
     *
     * @param array<string, list<int>> $porCampo
     */
    public static function devolver(string $formulario, array $porCampo): void
    {
        $sessao = self::sessao();
        $devolvidos = (array) $sessao->get(self::DEVOLVIDOS, []);
        $devolvidos[$formulario] = $porCampo;
        $sessao->set(self::DEVOLVIDOS, $devolvidos);
    }

    /** @return list<int> os ids devolvidos ao campo */
    public static function devolvidos(string $formulario, string $campo): array
    {
        $devolvidos = (array) self::sessao()->get(self::DEVOLVIDOS, []);
        $ids = $devolvidos[$formulario][$campo] ?? [];

        return is_array($ids) ? array_values(array_map('intval', $ids)) : [];
    }

    private static function sessao(): SessionInterface
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof SessionAwareWebApplicationInterface) {
            throw new RuntimeException('Sem sessão, não há como prender o documento a quem o gerou.', 403);
        }

        return $aplicacao->getSession();
    }
}
