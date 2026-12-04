<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Cifra;

/** Cifra dos dados pessoais sensíveis (ADR 0007, RN-90). A chave fica fora do repositório e do banco. */
interface Cifra
{
    /** Falso sem a chave: quem coleta dados sensíveis fica fora do ar e não grava nada. */
    public function disponivel(): bool;

    /** @throws CifraIndisponivel sem a chave */
    public function cifrar(string $claro): string;

    /** Null quando a chave não abre o texto guardado (chave trocada ou texto corrompido). */
    public function decifrar(string $guardado): ?string;

    /** Resumo com chave, sempre igual para o mesmo texto, para buscar sem decifrar. @throws CifraIndisponivel */
    public function resumo(string $claro): string;
}
