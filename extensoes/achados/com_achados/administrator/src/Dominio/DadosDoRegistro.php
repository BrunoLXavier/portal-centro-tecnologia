<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

use DateTimeImmutable;

/** O que chega do navegador para registrar um achado (telas 12 e 13). */
final class DadosDoRegistro
{
    /** @param list<Marcacao> $marcacoes */
    public function __construct(
        public readonly int $autorId,
        public readonly string $endereco,
        public readonly string $tituloDaTela,
        public readonly string $descricao,
        public readonly array $marcacoes,
        public readonly DadosTecnicos $dadosTecnicos,
        public readonly DateTimeImmutable $quando
    ) {
    }
}
