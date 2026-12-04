<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

/**
 * Chave do limite de envios (RN-23). Na rede da Firjan o prédio inteiro pode sair pelo mesmo IP, então a
 * chave soma ao IP um cookie aleatório do navegador (plano, ponto de atenção 4). O segredo do site
 * embaralha os dois, e a tabela nunca guarda o IP.
 */
final class ChaveDoEnvio
{
    public const COOKIE = 'centro_envio';

    /** Quem não devolve o cookie (robô, envio direto) cai num balde só, por IP. */
    private const SEM_COOKIE = 'sem-cookie';

    public static function calcular(string $ip, string $cookie, string $segredo): string
    {
        $navegador = self::cookieValido($cookie) ? $cookie : self::SEM_COOKIE;

        return hash_hmac('sha256', "{$ip}|{$navegador}", $segredo);
    }

    public static function novoCookie(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function cookieValido(string $cookie): bool
    {
        return preg_match('/^[0-9a-f]{32}$/', $cookie) === 1;
    }
}
