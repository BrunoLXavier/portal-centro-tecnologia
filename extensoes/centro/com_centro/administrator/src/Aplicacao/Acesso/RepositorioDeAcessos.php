<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\MudancaDeEstadoDoAcesso;

/** Onde ficam os pedidos de acesso (RN-85 a RN-93). O CPF já chega cifrado. */
interface RepositorioDeAcessos
{
    /** Grava o pedido como "recebido" e devolve o número (RN-91). */
    public function gravar(PedidoDeAcesso $pedido, CpfGuardado $cpf, ?int $contaId, DateTimeImmutable $quando): int;

    public function mudarEstado(int $numero, MudancaDeEstadoDoAcesso $mudanca, DateTimeImmutable $quando): void;

    /** @return list<AcessoResumido> os pedidos da conta, do mais novo ao mais antigo */
    public function daConta(int $contaId): array;

    /** @return list<int> pedidos encerrados antes de $limite e com os dados sensíveis ainda guardados (RN-93) */
    public function vencidos(DateTimeImmutable $limite): array;

    /**
     * Apaga CPF, resumo e linhas dos arquivos e marca a data (RN-93).
     *
     * @return list<string> os arquivos a apagar do disco, relativos à pasta dos documentos
     */
    public function apagarDados(int $numero, DateTimeImmutable $quando): array;
}
