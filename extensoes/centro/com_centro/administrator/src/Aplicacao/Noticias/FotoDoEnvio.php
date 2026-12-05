<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

/** Porta da foto que chega com a notícia (RN-31, RN-36, RN-38). */
interface FotoDoEnvio
{
    public const FORMATO = 'foto_formato';
    public const GRANDE = 'foto_grande';
    public const FALHOU = 'foto_falhou';

    public function enviada(): bool;

    /** O tamanho do arquivo, para o limite da configuração do formulário (RN-118). */
    public function bytes(): int;

    /** Um dos códigos acima, ou nulo quando a foto pode ser gravada. */
    public function erro(): ?string;

    /** Grava a foto reduzida e devolve o caminho relativo à raiz do site. */
    public function gravar(): string;
}
