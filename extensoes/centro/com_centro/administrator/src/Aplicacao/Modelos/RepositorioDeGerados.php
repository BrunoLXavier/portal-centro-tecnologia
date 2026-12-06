<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;

/** Os PDFs gerados no site e os valores do preenchimento (RN-156 a RN-158). */
interface RepositorioDeGerados
{
    /** Grava o documento ($id e o que não é conhecido ainda são ignorados) e devolve o id. */
    public function gravar(DocumentoGuardado $documento): int;

    public function documento(int $id): ?DocumentoGuardado;

    /** @return list<DocumentoGuardado> os do pedido, do mais antigo ao mais novo */
    public function doPedido(string $formulario, int $pedidoId): array;

    /** Quantos foram gerados desde o instante, pela sessão ou, sem ela, no site inteiro (limite de gerações). */
    public function geradosDesde(DateTimeImmutable $desde, ?string $sessao = null): int;

    /** Prende o rascunho ao pedido gravado (RN-157), como a versão dada (RN-158). */
    public function anexar(int $id, int $pedidoId, ?int $donoId, int $versao = 1): void;

    /** O estado do pedido do formulário; null quando o pedido não existe (RN-158). */
    public function estadoDoPedido(string $formulario, int $pedidoId): ?string;

    /** RN-157: esvazia valores e cifrados dos documentos do pedido. */
    public function apagarValoresDoPedido(string $formulario, int $pedidoId): void;

    /** RN-157: esvazia os valores dos pedidos que já chegaram ao fim e escaparam; devolve quantos. */
    public function apagarValoresDosPedidosNoFim(): int;

    /** @return list<DocumentoGuardado> os rascunhos sem pedido criados antes do instante (RN-156) */
    public function rascunhosAntesDe(DateTimeImmutable $instante): array;

    public function apagar(int $id): void;
}
