<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\CifraIndisponivel;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use InvalidArgumentException;

/**
 * O pedido como vai para o banco. Só nasce por de(), que cifra um a um os campos que o caminho marcou como sensíveis
 * (RN-111): não há como montar um pedido guardado com dado sensível em claro.
 */
final readonly class PedidoGuardado
{
    /**
     * @param array<string, string> $respostas
     * @param list<string> $cifrados
     */
    private function __construct(
        public Solicitante $solicitante,
        public string $coordenacao,
        public ?int $coordenacaoId,
        public TipoAdministrativo $tipo,
        public array $respostas,
        public array $cifrados,
    ) {
    }

    /**
     * @throws InvalidArgumentException com erros no pedido
     * @throws CifraIndisponivel com campo sensível e sem a chave
     */
    public static function de(PedidoAdministrativo $pedido, Cifra $cifra): self
    {
        if ($pedido->erros() !== [] || $pedido->tipo === null) {
            throw new InvalidArgumentException('Pedido com erros não se grava.');
        }
        $valores = $pedido->respostas->valores;
        foreach ($pedido->respostas->sensiveis as $campo) {
            $valores[$campo] = $cifra->cifrar($valores[$campo]);
        }

        $sensiveis = $pedido->respostas->sensiveis;

        return new self(
            $pedido->solicitante,
            $pedido->coordenacao,
            $pedido->coordenacaoId,
            $pedido->tipo,
            $valores,
            $sensiveis
        );
    }
}
