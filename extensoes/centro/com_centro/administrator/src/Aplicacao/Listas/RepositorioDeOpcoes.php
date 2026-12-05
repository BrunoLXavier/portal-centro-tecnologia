<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Listas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Listas\AcaoSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;

interface RepositorioDeOpcoes
{
    /** @return list<Opcao> na ordem de exibição */
    public function ativas(Lista $lista): array;

    /** @return list<Opcao> na ordem de exibição, ativas e inativas */
    public function todas(Lista $lista): array;

    public function opcao(int $id): ?Opcao;

    /** Quantos registros apontam para a opção. */
    public function usos(int $opcaoId): int;

    /** Grava e devolve o ID; opção nova entra no fim da lista. */
    public function salvar(Opcao $opcao): int;

    public function excluir(int $opcaoId): void;

    /** @return list<Sugestao> da mais antiga para a mais nova */
    public function sugestoesPendentes(): array;

    /** RN-148: o texto do "Outro" de um dado contábil do Pedido administrativo vira sugestão pendente. */
    public function sugerirDoAdministrativo(
        Lista $lista,
        string $texto,
        int $administrativoId,
        DateTimeImmutable $quando
    ): void;

    /** Registra a decisão e, com opção, faz o registro de origem apontar para ela, sem apagar o texto. */
    public function resolverSugestao(Sugestao $sugestao, AcaoSugestao $acao, ?int $opcaoId): void;
}
