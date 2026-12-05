<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\CpfGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Dominio\Visitantes\CodigoDeCorrecao;

/**
 * Grava os visitantes de um pedido de visita ou de evento (RN-98), com o CPF cifrado (RN-101). No pedido de quem
 * não entrou, cria o código de correção e devolve o código em claro, que só aparece na confirmação (RN-100).
 */
final class GuardarVisitantes
{
    public function __construct(
        private readonly RepositorioDeVisitantes $repositorio,
        private readonly Cifra $cifra,
    ) {
    }

    public function executar(
        int $visitaId,
        ListaDeVisitantes $lista,
        bool $criarCodigo,
        DateTimeImmutable $quando
    ): ?string {
        $this->substituir($visitaId, $lista, $quando);
        if (!$criarCodigo) {
            return null;
        }
        $codigo = CodigoDeCorrecao::novo();
        $this->repositorio->gravarCodigo($visitaId, CodigoDeCorrecao::resumo($codigo));

        return $codigo;
    }

    public function substituir(int $visitaId, ListaDeVisitantes $lista, DateTimeImmutable $quando): void
    {
        $comCpf = array_map(
            fn (Visitante $visitante): array => [
                $visitante,
                // Sem a chave, o campo do CPF nem aparece no formulário; aqui, por garantia, nada vai sem cifra.
                CpfGuardado::de($this->cifra->disponivel() ? $visitante->cpf() : null, $this->cifra),
            ],
            $lista->visitantes
        );
        $this->repositorio->substituir($visitaId, $comCpf, $quando);
    }
}
