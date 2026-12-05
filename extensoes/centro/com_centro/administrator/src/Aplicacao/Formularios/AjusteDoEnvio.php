<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;

/**
 * A configuração no envio de um formulário (RN-114, RN-120): tira os campos desligados, também os forjados (foco 3),
 * e junta as conferências de hoje com as do formulário e do Solicitante. Sem configuração, deixa tudo como está.
 */
final class AjusteDoEnvio
{
    /** @param array<string, string> $nomesDoSolicitante o nome no formulário, quando difere da chave do catálogo */
    public function __construct(
        private readonly ?ConfiguracaoEfetiva $configuracao,
        private readonly array $nomesDoSolicitante = [],
    ) {
    }

    /** @param array<string, string> $nomesDoSolicitante */
    public static function de(
        ?ConsultarConfiguracao $consultar,
        string $formulario,
        array $nomesDoSolicitante = []
    ): self {
        return new self($consultar === null ? null : $consultar($formulario), $nomesDoSolicitante);
    }

    /**
     * @param array<string, mixed> $campos como vêm do site
     * @return array<string, mixed>
     */
    public function semDesligados(array $campos): array
    {
        if ($this->configuracao === null) {
            return $campos;
        }
        $solicitante = $this->configuracao->comum(Solicitante::CHAVE);
        if ($solicitante !== null) {
            foreach ($solicitante->todosOsCampos() as $campo) {
                if (!$campo->aparece) {
                    unset($campos[$this->nomesDoSolicitante[$campo->chave()] ?? $campo->chave()]);
                }
            }
        }

        return $this->configuracao->descartarDesligados($campos);
    }

    /**
     * @param array<string, string> $deHoje
     * @param array<string, mixed> $campos
     * @param array<string, list<int>> $arquivos os tamanhos em bytes, por nome do campo de anexo
     * @param list<string> $fechados chaves que uma regra do formulário fechou
     * @return array<string, string>
     */
    public function erros(array $deHoje, array $campos, array $arquivos = [], array $fechados = []): array
    {
        if ($this->configuracao === null) {
            return $deHoje;
        }
        $erros = (new ConferenciaAjustada($this->configuracao))->juntar($deHoje, $campos, $arquivos, $fechados);
        $solicitante = $this->configuracao->comum(Solicitante::CHAVE);

        return $solicitante === null
            ? $erros
            : (new ConferenciaAjustada($solicitante, $this->nomesDoSolicitante))->juntar($erros, $campos);
    }

    /** Desligado, o campo não vale nem forjado: os anexos dele não se guardam (foco 3). */
    public function aparece(string $campo): bool
    {
        return $this->configuracao?->campo($campo)->aparece ?? true;
    }

    /** Os limites do campo pela configuração (RN-118), ou nulo sem ela. */
    public function limites(string $campo): ?Limites
    {
        return $this->configuracao?->campo($campo)?->limites;
    }
}
