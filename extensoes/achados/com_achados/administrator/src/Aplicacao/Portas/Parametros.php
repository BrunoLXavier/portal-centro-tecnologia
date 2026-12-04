<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao\Portas;

/**
 * Opções do recurso (tela 30). Ponto de extensão (RN-ACH-13): o hospedeiro pode fornecer as suas, com vigência;
 * sem hospedeiro, valem as opções do componente.
 */
interface Parametros
{
    public function ligado(): bool;

    /** Atalho de teclado, como "Ctrl+Alt+R". */
    public function atalho(): string;

    public function limiteDeMarcacoes(): int;

    /** Zero: sem limite (RN-ACH-06). */
    public function limiteDiario(): int;

    public function diasDeRetencao(): int;

    /** Em bytes. */
    public function tamanhoMaximoDaCaptura(): int;

    /** A versão do site que vai nos dados técnicos (RN-ACH-04). */
    public function versaoDoSite(): string;
}
