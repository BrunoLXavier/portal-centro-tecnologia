<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Cifra;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\CifraIndisponivel;

/**
 * Cifra com a extensão sodium (ADR 0007): secretbox para guardar e HMAC-SHA256 para o resumo da busca, cada um com
 * uma subchave derivada da chave da instalação, que vem da variável de ambiente.
 */
final class CifraSodium implements Cifra
{
    public const VARIAVEL = 'CENTRO_CHAVE_CIFRA';
    private const CONTEXTO = 'centro01';
    private const SUBCHAVE_CIFRA = 1;
    private const SUBCHAVE_RESUMO = 2;

    private ?string $chave;

    public function __construct(?string $chaveEmBase64 = null)
    {
        $texto = $chaveEmBase64 ?? (getenv(self::VARIAVEL) ?: '');
        $chave = base64_decode(trim($texto), true);
        $this->chave = is_string($chave) && strlen($chave) === SODIUM_CRYPTO_KDF_KEYBYTES ? $chave : null;
    }

    public function disponivel(): bool
    {
        return $this->chave !== null;
    }

    public function cifrar(string $claro): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($claro, $nonce, $this->subchave(self::SUBCHAVE_CIFRA)));
    }

    public function decifrar(string $guardado): ?string
    {
        $bruto = base64_decode($guardado, true);
        if ($this->chave === null || !is_string($bruto) || strlen($bruto) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($bruto, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $claro = sodium_crypto_secretbox_open(
            substr($bruto, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $nonce,
            $this->subchave(self::SUBCHAVE_CIFRA)
        );

        return $claro === false ? null : $claro;
    }

    public function resumo(string $claro): string
    {
        return hash_hmac('sha256', $claro, $this->subchave(self::SUBCHAVE_RESUMO));
    }

    /** Uma chave nova, em base64, para o comando centro:chave. */
    public static function chaveNova(): string
    {
        return base64_encode(sodium_crypto_kdf_keygen());
    }

    private function subchave(int $numero): string
    {
        if ($this->chave === null) {
            throw new CifraIndisponivel('O site está sem a chave da cifra (' . self::VARIAVEL . ').');
        }

        $tamanho = SODIUM_CRYPTO_SECRETBOX_KEYBYTES;

        return sodium_crypto_kdf_derive_from_key($tamanho, $numero, self::CONTEXTO, $this->chave);
    }
}
