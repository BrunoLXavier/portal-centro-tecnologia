<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;

/**
 * Lê o que a tela Centro › Formulários enviou (RF-63) como ajustes, sem confiar em nada: o que não tem a forma
 * esperada vira "sem mudança", e o SalvarConfiguracao confere o resto contra o catálogo (foco 2 do plano).
 */
final class AjustesDaTela
{
    public function __construct(private readonly DateTimeImmutable $agora, private readonly int $quem)
    {
    }

    /**
     * @param array<mixed> $campos campos[bloco][campo][rotulo|ajuda|aparece|obrigatorio|ordem|limites]
     * @param array<mixed> $blocos blocos[bloco][ordem]
     * @return list<Ajuste>
     */
    public function ler(array $campos, array $blocos): array
    {
        $ajustes = [];
        foreach ($campos as $bloco => $porCampo) {
            foreach (is_array($porCampo) ? $porCampo : [] as $campo => $dados) {
                $ajustes[] = $this->doCampo((string) $bloco, (string) $campo, is_array($dados) ? $dados : []);
            }
        }
        foreach ($blocos as $bloco => $dados) {
            $ordem = self::inteiro(is_array($dados) ? ($dados['ordem'] ?? null) : null);
            $ajustes[] = new Ajuste(
                bloco: (string) $bloco,
                campo: null,
                rotulo: null,
                ajuda: null,
                aparece: null,
                obrigatorio: null,
                limites: null,
                ordem: $ordem,
                alteradoEm: $this->agora,
                alteradoPor: $this->quem
            );
        }

        return $ajustes;
    }

    /** @param array<mixed> $dados */
    private function doCampo(string $bloco, string $campo, array $dados): Ajuste
    {
        $limites = $dados['limites'] ?? null;

        return new Ajuste(
            $bloco,
            $campo,
            self::texto($dados['rotulo'] ?? null),
            self::texto($dados['ajuda'] ?? null),
            self::sim($dados['aparece'] ?? null),
            self::sim($dados['obrigatorio'] ?? null),
            is_array($limites) ? Limites::deValores($limites) : null,
            self::inteiro($dados['ordem'] ?? null),
            $this->agora,
            $this->quem
        );
    }

    private static function texto(mixed $valor): ?string
    {
        return is_string($valor) ? $valor : null;
    }

    private static function sim(mixed $valor): ?bool
    {
        return $valor === '1' ? true : ($valor === '0' ? false : null);
    }

    private static function inteiro(mixed $valor): ?int
    {
        return is_string($valor) && ctype_digit($valor) ? (int) $valor : null;
    }
}
