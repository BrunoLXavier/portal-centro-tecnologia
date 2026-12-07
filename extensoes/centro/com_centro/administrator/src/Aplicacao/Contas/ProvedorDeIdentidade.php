<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;

/** Porta: a Microsoft (Entra ID), por OpenID Connect (RF-77, ADR 0014). */
interface ProvedorDeIdentidade
{
    /** Diretório, aplicativo e segredo presentes no ambiente (RN-173). */
    public function configurado(): bool;

    /** O ID do diretório da Firjan. */
    public function diretorio(): string;

    public function enderecoDeEntrada(PedidoDeEntrada $pedido, string $retorno): string;

    /**
     * Troca o código pelo token e confere emissor, público, diretório, validade e `nonce`.
     *
     * @throws FalhaNaEntrada
     */
    public function identidade(string $codigo, PedidoDeEntrada $pedido, string $retorno): IdentidadeMicrosoft;
}
