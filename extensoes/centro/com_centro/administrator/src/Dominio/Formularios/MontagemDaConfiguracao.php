<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

use DateTimeImmutable;

/** Junta os ajustes ao catálogo, bloco a bloco, para a ConfiguracaoEfetiva. */
final class MontagemDaConfiguracao
{
    /** @var array<string, Ajuste> por "bloco" (ordem do bloco) ou "bloco.campo" */
    private array $ajustes = [];

    /** @param list<Ajuste> $ajustes */
    public function __construct(array $ajustes, private readonly TetoDoServidor $teto)
    {
        foreach ($ajustes as $ajuste) {
            $this->ajustes[self::chave($ajuste->bloco, $ajuste->campo)] = $ajuste;
        }
    }

    public static function chave(string $bloco, ?string $campo): string
    {
        return $campo === null ? $bloco : $bloco . '.' . $campo;
    }

    /** @return list<BlocoDoCatalogo> Primeiro e Ultimo fixos; os livres pela ordem ajustada */
    public function blocosEmOrdem(Catalogo $catalogo): array
    {
        $porPosicao = ['primeiro' => [], 'livre' => [], 'ultimo' => []];
        foreach ($catalogo->blocos as $indice => $bloco) {
            $ordem = $bloco->posicao === PosicaoDoBloco::Livre ? $this->ordem($bloco->chave, null, $indice) : $indice;
            $porPosicao[$bloco->posicao->value][] = [$ordem, $indice, $bloco];
        }

        return [...self::ordenados($porPosicao['primeiro']), ...self::ordenados($porPosicao['livre']),
            ...self::ordenados($porPosicao['ultimo'])];
    }

    /** @return list<CampoEfetivo> os de cima pela ordem ajustada, cada dependente logo depois do seu */
    public function campos(BlocoDoCatalogo $bloco): array
    {
        $efetivos = [];
        foreach ($bloco->campos as $campo) {
            $efetivos[$campo->chave] = $this->efetivo($bloco, $campo, $efetivos);
        }
        $raizes = [];
        foreach ($bloco->campos as $indice => $campo) {
            if ($campo->pai === null || $bloco->campo($campo->pai) === null) {
                $raizes[] = [$this->ordem($bloco->chave, $campo->chave, $indice), $indice, $campo];
            }
        }
        $emOrdem = [];
        foreach (self::ordenados($raizes) as $raiz) {
            $this->comDependentes($bloco, $raiz, $efetivos, $emOrdem);
        }

        return $emOrdem;
    }

    /**
     * @param array<string, CampoEfetivo> $efetivos
     * @param list<CampoEfetivo> $emOrdem
     */
    private function comDependentes(
        BlocoDoCatalogo $bloco,
        CampoDoCatalogo $campo,
        array $efetivos,
        array &$emOrdem
    ): void {
        $emOrdem[] = $efetivos[$campo->chave];
        foreach ($bloco->campos as $filho) {
            if ($filho->pai === $campo->chave) {
                $this->comDependentes($bloco, $filho, $efetivos, $emOrdem);
            }
        }
    }

    /** @param array<string, CampoEfetivo> $jaMontados os de cima vêm antes no catálogo */
    private function efetivo(BlocoDoCatalogo $bloco, CampoDoCatalogo $campo, array $jaMontados): CampoEfetivo
    {
        $ajuste = $this->ajustes[self::chave($bloco->chave, $campo->chave)] ?? null;
        [$aparece, $desligadoEm] = self::aparece($campo, $ajuste, $jaMontados[$campo->pai ?? ''] ?? null);
        $obrigatorio = ($campo->travado() && $campo->obrigatorio) || ($ajuste->obrigatorio ?? $campo->obrigatorio);

        return new CampoEfetivo(
            $campo,
            self::texto($ajuste?->rotulo),
            self::texto($ajuste?->ajuda),
            $aparece,
            $obrigatorio,
            $this->limites($campo, $ajuste),
            $desligadoEm,
            $ajuste !== null,
        );
    }

    /**
     * Trava vence o ajuste (RN-115); o de cima desligado desliga o de baixo (RN-117).
     *
     * @return array{bool, ?DateTimeImmutable} se aparece e, quando não, desde quando
     */
    private static function aparece(CampoDoCatalogo $campo, ?Ajuste $ajuste, ?CampoEfetivo $pai): array
    {
        $aparece = $campo->travado() || ($ajuste->aparece ?? true);
        $desligadoEm = $aparece ? null : $ajuste?->alteradoEm;
        if ($pai !== null && !$pai->aparece) {
            return [false, self::maisAntiga($desligadoEm, $pai->desligadoEm)];
        }

        return [$aparece, $desligadoEm];
    }

    private function limites(CampoDoCatalogo $campo, ?Ajuste $ajuste): Limites
    {
        $chaves = $campo->tipo->limitesQueTem();
        $limites = $campo->padrao->comAjuste(($ajuste->limites ?? new Limites())->so($chaves))
            ->limitadoA($campo->teto)->so($chaves);
        if ($campo->tipo !== TipoDeCampo::Anexo || $limites->megabytes === null) {
            return $limites;
        }
        $megabytes = max(1, min($limites->megabytes, $this->teto->megabytesPorArquivo()));
        $arquivos = $limites->arquivos === null
            ? null
            : max(1, min($limites->arquivos, intdiv($this->teto->megabytesPorEnvio(), $megabytes)));

        return new Limites(arquivos: $arquivos, megabytes: $megabytes);
    }

    private function ordem(string $bloco, ?string $campo, int $indice): int
    {
        return $this->ajustes[self::chave($bloco, $campo)]->ordem ?? $indice;
    }

    /**
     * @template T
     * @param list<array{int, int, T}> $itens ordem, posição no catálogo e o item
     * @return list<T>
     */
    private static function ordenados(array $itens): array
    {
        usort($itens, static fn (array $a, array $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_map(static fn (array $item) => $item[2], $itens);
    }

    private static function texto(?string $texto): ?string
    {
        $limpo = trim((string) $texto);

        return $limpo === '' ? null : $limpo;
    }

    private static function maisAntiga(?DateTimeImmutable $a, ?DateTimeImmutable $b): ?DateTimeImmutable
    {
        return $a === null || ($b !== null && $b < $a) ? $b : $a;
    }
}
