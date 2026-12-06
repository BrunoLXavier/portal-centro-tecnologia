<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/**
 * O aviso por e-mail de pedido novo à equipe que atende (ADR 0006, RN-61, RN-62). Falha no envio não volta como
 * exceção: vai para o registro, e o pedido segue gravado.
 */
interface AvisoPorEmail
{
    public function pedidoDeManutencao(int $numero, string $para): void;

    /** @param int $conflitos quantos pedidos disputam a sala no período (RN-14) */
    public function pedidoDeVisita(int $visitaId, int $conflitos, string $para): void;

    /** RN-92: o pedido inteiro, com o CPF em claro, que só existe na memória do envio; sem os arquivos. */
    public function pedidoDeAcesso(int $numero, PedidoDeAcesso $pedido, string $para): void;

    /** RN-104: o resumo do dia à recepção, só com as contagens e o link da lista, sem nomes. */
    public function resumoDaRecepcao(DateTimeImmutable $dia, int $visitantes, int $pedidos, string $para): void;

    /** RN-112: o número, o tipo e a plataforma, e o link da ficha; sem nome, dado sensível nem anexo. */
    public function pedidoAdministrativo(int $numero, TipoAdministrativo $tipo, bool $corrigido, string $para): void;

    /** RN-158: um documento gerado no site foi corrigido; só o número e o link da ficha, sem nome nem valores. */
    public function documentoCorrigido(string $formulario, int $numero, string $para): void;
}
