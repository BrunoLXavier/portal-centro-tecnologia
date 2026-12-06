<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;

/**
 * RN-158: a correção de um documento gerado avisa a equipe que recebe o pedido novo do formulário: o financeiro do
 * tipo, a segurança ou a administração (ADR 0006). Sem endereço, nada sai.
 */
final class AvisarDocumentoCorrigido
{
    public function __construct(
        private readonly AvisoPorEmail $email,
        private readonly EnderecosDosAvisos $enderecos,
        private readonly EnderecosDoFinanceiro $financeiro,
    ) {
    }

    /** @param string $bloco no administrativo, o tipo do pedido (o bloco do campo do modelo) */
    public function avisar(string $formulario, int $numero, string $bloco): void
    {
        $tipo = TipoAdministrativo::tryFrom($bloco);
        $para = match ($formulario) {
            FimDoPedido::ADMINISTRATIVO => $tipo === null ? null : $this->financeiro->para($tipo),
            FimDoPedido::ACESSO => $this->enderecos->seguranca(),
            FimDoPedido::EVENTO => $this->enderecos->administracao(),
            default => null,
        };
        if ($para !== null) {
            $this->email->documentoCorrigido($formulario, $numero, $para);
        }
    }
}
