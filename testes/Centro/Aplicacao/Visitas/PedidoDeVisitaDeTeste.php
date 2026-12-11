<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;

/** Os campos de um pedido de visita válido, para quinta, 10/12/2026, das 10h às 12h, na sala 2. */
final class PedidoDeVisitaDeTeste
{
    public const SALA = 2;
    public const TIPO_PADRAO = 9;

    /**
     * @param array<string, mixed> $campos o que muda do pedido padrão
     * @return array<string, mixed>
     */
    public static function campos(array $campos = []): array
    {
        $campos += [
            'data' => '2026-12-10',
            'inicio' => '10:00',
            'fim' => '12:00',
            'sala_id' => (string) self::SALA,
            'tipo_id' => (string) self::TIPO_PADRAO,
            'organizacoes' => ['11'],
            'objetivo_id' => '21',
            'unidade_id' => '31',
            'demandante' => 'Pessoa Exemplo F',
            'cargo_id' => '41',
            'email' => 'pessoa.f@exemplo.invalid',
            'procedencia' => 'nacional',
            'area_interesse_id' => '51',
            'iniciativa' => 'interna',
            'pessoas' => '5',
            'ciente' => '1',
            PedidoDeVisita::ARMADILHA => '',
        ];

        return $campos + [
            'inicio_em' => "{$campos['data']} {$campos['inicio']}",
            'fim_em' => "{$campos['data']} {$campos['fim']}",
        ];
    }
}
