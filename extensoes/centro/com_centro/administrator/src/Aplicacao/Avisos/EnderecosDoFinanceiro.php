<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/**
 * RN-112: os e-mails do financeiro, um geral e um por equipe (compras, pagamentos, viagens e protocolo). O da equipe
 * vazio usa o geral; os dois vazios, o pedido é gravado sem aviso.
 */
final readonly class EnderecosDoFinanceiro
{
    /** @param array<string, string> $porEquipe endereço por equipe do tipo */
    public function __construct(private string $geral, private array $porEquipe)
    {
    }

    public function para(TipoAdministrativo $tipo): ?string
    {
        $daEquipe = trim($this->porEquipe[$tipo->equipe()] ?? '');
        $endereco = $daEquipe !== '' ? $daEquipe : trim($this->geral);

        return $endereco === '' ? null : $endereco;
    }
}
