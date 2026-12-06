<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\AnexosDosPedidos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** Anota o nome de cada PDF que entra no pedido como versão corrigida (RN-158). */
final class AnexosEmMemoria implements AnexosDosPedidos
{
    /** @var list<string> */
    public array $nomes = [];

    public function anexar(string $formulario, int $pedidoId, string $campo, DocumentoDoEnvio $documento): void
    {
        $this->nomes[] = $documento->nomeOriginal();
    }
}
