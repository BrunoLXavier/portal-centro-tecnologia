<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

/**
 * O que a ida à Microsoft guarda na sessão para conferir a volta (RF-77): o `state` contra falsificação, o `nonce`
 * que volta no token e o verificador do PKCE.
 */
final readonly class PedidoDeEntrada
{
    private function __construct(public string $estado, public string $nonce, public string $verificador)
    {
    }

    public static function novo(): self
    {
        return new self(self::aleatorio(), self::aleatorio(), self::aleatorio() . self::aleatorio());
    }

    /** @param array<mixed> $dados */
    public static function daSessao(array $dados): ?self
    {
        $estado = $dados['estado'] ?? null;
        $nonce = $dados['nonce'] ?? null;
        $verificador = $dados['verificador'] ?? null;
        if (!is_string($estado) || !is_string($nonce) || !is_string($verificador) || $estado === '') {
            return null;
        }

        return new self($estado, $nonce, $verificador);
    }

    /** @return array{estado: string, nonce: string, verificador: string} */
    public function paraSessao(): array
    {
        return ['estado' => $this->estado, 'nonce' => $this->nonce, 'verificador' => $this->verificador];
    }

    /** O desafio S256 do PKCE. */
    public function desafio(): string
    {
        return self::base64url(hash('sha256', $this->verificador, true));
    }

    public function confere(string $estadoQueVoltou): bool
    {
        return $estadoQueVoltou !== '' && hash_equals($this->estado, $estadoQueVoltou);
    }

    private static function aleatorio(): string
    {
        return self::base64url(random_bytes(32));
    }

    private static function base64url(string $bruto): string
    {
        return rtrim(strtr(base64_encode($bruto), '+/', '-_'), '=');
    }
}
