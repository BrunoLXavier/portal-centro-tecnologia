<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * O que o caminho leu do formulário: só os campos que o tipo e os desvios abriram (foco da revisão 1), os erros por
 * campo, quais valores são sensíveis (RN-111, cifrados um a um) e os campos de anexo abertos.
 */
final readonly class Respostas
{
    /**
     * @param array<string, string> $valores
     * @param array<string, string> $erros
     * @param list<string> $sensiveis
     * @param list<CampoDeAnexo> $anexos
     * @param list<string> $naoVoltam os sensíveis perguntados, mesmo sem resposta válida (RN-111)
     */
    public function __construct(
        public array $valores,
        public array $erros,
        public array $sensiveis,
        public array $anexos,
        public array $naoVoltam = [],
    ) {
    }

    public function sensivel(string $campo): bool
    {
        return in_array($campo, $this->sensiveis, true);
    }
}
