<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao\Portas;

/** Guarda as capturas fora das pastas públicas do site (RN-ACH-12). */
interface ArmazemDeImagens
{
    /** @return string o nome com que a imagem foi guardada */
    public function gravar(int $achadoId, string $conteudo, string $extensao): string;

    public function ler(string $nome): ?string;

    public function apagar(string $nome): void;
}
