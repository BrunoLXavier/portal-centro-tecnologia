<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Contas;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\FalhaNaEntrada;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\PedidoDeEntrada;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ProvedorDeIdentidade;
use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;
use Joomla\Http\Http;

/**
 * Entrada pela Microsoft com o fluxo de código do OpenID Connect (RF-77, ADR 0014). O `id_token` chega direto do
 * servidor da Microsoft, por TLS, na troca do código com o segredo: pelo OpenID Connect Core 3.1.3.7, isso dispensa
 * conferir a assinatura; emissor, público, diretório, validade e `nonce` são conferidos aqui.
 */
final class EntraOpenId implements ProvedorDeIdentidade
{
    public const DIRETORIO = 'CENTRO_ENTRA_DIRETORIO';
    public const APLICATIVO = 'CENTRO_ENTRA_APLICATIVO';
    public const SEGREDO = 'CENTRO_ENTRA_SEGREDO';
    private const BASE = 'https://login.microsoftonline.com/';
    private const ESCOPOS = 'openid profile email';
    private const PRAZO = 10;
    private const FOLGA_DO_RELOGIO = 300;

    public function __construct(
        private readonly Http $http,
        private readonly string $diretorio,
        private readonly string $aplicativo,
        private readonly string $segredo,
    ) {
    }

    public static function doAmbiente(Http $http): self
    {
        $ler = static fn (string $nome): string => trim((string) (getenv($nome) ?: ''));

        return new self($http, $ler(self::DIRETORIO), $ler(self::APLICATIVO), $ler(self::SEGREDO));
    }

    public function configurado(): bool
    {
        return $this->diretorio !== '' && $this->aplicativo !== '' && $this->segredo !== '';
    }

    public function diretorio(): string
    {
        return $this->diretorio;
    }

    public function enderecoDeEntrada(PedidoDeEntrada $pedido, string $retorno): string
    {
        return self::BASE . rawurlencode($this->diretorio) . '/oauth2/v2.0/authorize?' . http_build_query([
            'client_id' => $this->aplicativo,
            'response_type' => 'code',
            'response_mode' => 'query',
            'redirect_uri' => $retorno,
            'scope' => self::ESCOPOS,
            'state' => $pedido->estado,
            'nonce' => $pedido->nonce,
            'code_challenge' => $pedido->desafio(),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function identidade(string $codigo, PedidoDeEntrada $pedido, string $retorno): IdentidadeMicrosoft
    {
        $declaracoes = $this->declaracoes($this->tokenDeIdentidade($codigo, $pedido, $retorno));
        $this->conferir($declaracoes, $pedido);
        $email = (string) ($declaracoes['email'] ?? '') ?: (string) ($declaracoes['preferred_username'] ?? '');

        return new IdentidadeMicrosoft(
            (string) $declaracoes['oid'],
            (string) $declaracoes['tid'],
            trim((string) ($declaracoes['name'] ?? '')) ?: $email,
            $email
        );
    }

    private function tokenDeIdentidade(string $codigo, PedidoDeEntrada $pedido, string $retorno): string
    {
        try {
            $resposta = $this->http->post(
                self::BASE . rawurlencode($this->diretorio) . '/oauth2/v2.0/token',
                http_build_query([
                    'client_id' => $this->aplicativo,
                    'client_secret' => $this->segredo,
                    'grant_type' => 'authorization_code',
                    'code' => $codigo,
                    'redirect_uri' => $retorno,
                    'code_verifier' => $pedido->verificador,
                    'scope' => self::ESCOPOS,
                ]),
                ['Content-Type' => 'application/x-www-form-urlencoded'],
                self::PRAZO
            );
        } catch (\Throwable $erro) {
            throw new FalhaNaEntrada('Sem resposta da Microsoft: ' . $erro->getMessage(), 0, $erro);
        }
        $corpo = json_decode((string) $resposta->getBody(), true);
        if ($resposta->getStatusCode() !== 200 || !is_array($corpo) || !is_string($corpo['id_token'] ?? null)) {
            $motivo = is_array($corpo) ? (string) ($corpo['error'] ?? '') : '';
            $situacao = $resposta->getStatusCode() . ' ' . $motivo;
            throw new FalhaNaEntrada('A Microsoft recusou o código (' . $situacao . ').');
        }

        return $corpo['id_token'];
    }

    /** @return array<string, mixed> */
    private function declaracoes(string $token): array
    {
        $partes = explode('.', $token);
        $carga = count($partes) === 3 ? base64_decode(strtr($partes[1], '-_', '+/'), true) : false;
        $declaracoes = is_string($carga) ? json_decode($carga, true) : null;
        if (!is_array($declaracoes)) {
            throw new FalhaNaEntrada('O token de identidade veio ilegível.');
        }

        return $declaracoes;
    }

    /** @param array<string, mixed> $declaracoes */
    private function conferir(array $declaracoes, PedidoDeEntrada $pedido): void
    {
        $agora = time();
        $esperado = [
            'iss' => self::BASE . $this->diretorio . '/v2.0',
            'aud' => $this->aplicativo,
            'tid' => $this->diretorio,
        ];
        foreach ($esperado as $nome => $valor) {
            if (!is_string($declaracoes[$nome] ?? null) || strcasecmp($declaracoes[$nome], $valor) !== 0) {
                throw new FalhaNaEntrada('O token de identidade não confere (' . $nome . ').');
            }
        }
        if (!is_string($declaracoes['nonce'] ?? null) || !hash_equals($pedido->nonce, $declaracoes['nonce'])) {
            throw new FalhaNaEntrada('O token de identidade não confere (nonce).');
        }
        if ((int) ($declaracoes['exp'] ?? 0) + self::FOLGA_DO_RELOGIO < $agora) {
            throw new FalhaNaEntrada('O token de identidade venceu.');
        }
        if (!is_string($declaracoes['oid'] ?? null) || $declaracoes['oid'] === '') {
            throw new FalhaNaEntrada('O token de identidade veio sem a pessoa (oid).');
        }
    }
}
