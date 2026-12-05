<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConferenciaDosAjustes;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;

/**
 * Grava a configuração de um formulário (RF-63): com qualquer erro, nada é gravado (foco 2 do plano). O que ficou igual
 * ao padrão não vira linha nem é conferido, para que "sem ajuste" continue sendo o site de hoje (RN-114).
 */
final class SalvarConfiguracao
{
    public function __construct(
        private readonly RegistroDeCatalogos $registro,
        private readonly AjustesDosFormularios $ajustes,
        private readonly TetoDoServidorAtual $teto,
    ) {
    }

    /**
     * @param list<Ajuste> $ajustes
     * @return array<string, string> mensagem por "bloco" ou "bloco.campo"; vazia quando gravou
     */
    public function __invoke(string $formulario, array $ajustes): array
    {
        $catalogo = $this->registro->catalogo($formulario);
        if ($catalogo === null) {
            return ['' => 'Formulário desconhecido.'];
        }
        $mudados = array_values(array_filter(array_map(
            static fn (Ajuste $ajuste) => self::semOPadrao($catalogo, $ajuste),
            $ajustes
        )));
        $erros = ConferenciaDosAjustes::erros($catalogo, $mudados, $this->teto->ler());
        if ($erros !== []) {
            return $erros;
        }
        $this->ajustes->substituir($formulario, $mudados);

        return [];
    }

    /** O ajuste só com o que difere do padrão; nulo quando nada difere. */
    private static function semOPadrao(Catalogo $catalogo, Ajuste $ajuste): ?Ajuste
    {
        $bloco = $catalogo->bloco($ajuste->bloco);
        $campo = $ajuste->campo === null ? null : $bloco?->campo($ajuste->campo);
        $indice = $campo === null
            ? array_search($bloco, $catalogo->blocos, true)
            : array_search($campo, $bloco->campos, true);
        $diferente = [
            'rotulo' => self::texto($ajuste->rotulo),
            'ajuda' => self::texto($ajuste->ajuda),
            'aparece' => $ajuste->aparece === false ? false : null,
            'obrigatorio' => $ajuste->obrigatorio === $campo?->obrigatorio ? null : $ajuste->obrigatorio,
            'limites' => self::limites($campo, $ajuste->limites),
            'ordem' => $ajuste->ordem === $indice ? null : $ajuste->ordem,
        ];
        if (array_filter($diferente, static fn (mixed $valor) => $valor !== null) === []) {
            return null;
        }

        return new Ajuste(
            $ajuste->bloco,
            $ajuste->campo,
            ...$diferente,
            alteradoEm: $ajuste->alteradoEm,
            alteradoPor: $ajuste->alteradoPor
        );
    }

    private static function texto(?string $texto): ?string
    {
        $limpo = trim((string) $texto);

        return $limpo === '' ? null : $limpo;
    }

    private static function limites(?CampoDoCatalogo $campo, ?Limites $limites): ?Limites
    {
        if ($campo === null || $limites === null) {
            return null;
        }
        $diferentes = array_diff_assoc($limites->valores(), $campo->padrao->valores());

        return $diferentes === [] ? null : Limites::deValores($diferentes);
    }
}
