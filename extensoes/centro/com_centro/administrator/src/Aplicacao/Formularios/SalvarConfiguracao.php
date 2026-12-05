<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConferenciaDosAjustes;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConferenciaDoTexto;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;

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
        private readonly TextosAjustados $textos,
    ) {
    }

    /**
     * @param list<Ajuste> $ajustes
     * @param list<TextoAjustado> $textos só os que a tela mandou preenchidos (RN-121)
     * @return array<string, string> mensagem por "bloco", "bloco.campo" ou "texto.chave"; vazia quando gravou
     */
    public function __invoke(string $formulario, array $ajustes, array $textos = []): array
    {
        $catalogo = $this->registro->catalogo($formulario);
        if ($catalogo === null) {
            return ['' => 'Formulário desconhecido.'];
        }
        $mudados = array_values(array_filter(array_map(
            static fn (Ajuste $ajuste) => self::semOPadrao($catalogo, $ajuste),
            $ajustes
        )));
        $erros = ConferenciaDosAjustes::erros($catalogo, $mudados, $this->teto->ler())
            + self::errosDosTextos($catalogo, $textos);
        if ($erros !== []) {
            return $erros;
        }
        $this->ajustes->substituir($formulario, $mudados);
        $this->textos->substituir($formulario, $textos);

        return [];
    }

    /**
     * RN-122 e RN-124, também quando o texto chega por requisição forjada.
     *
     * @param list<TextoAjustado> $textos
     * @return array<string, string>
     */
    private static function errosDosTextos(Catalogo $catalogo, array $textos): array
    {
        $erros = [];
        foreach ($textos as $texto) {
            $doCatalogo = $catalogo->texto($texto->chave);
            $erro = $doCatalogo === null
                ? 'Este texto não é deste formulário.'
                : ConferenciaDoTexto::erro($doCatalogo, $texto->texto);
            if ($erro !== null) {
                $erros['texto.' . $texto->chave] = $erro;
            }
        }

        return $erros;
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
