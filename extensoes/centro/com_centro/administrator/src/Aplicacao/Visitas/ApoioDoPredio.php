<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Placa;

/** RN-28: o bloco "Apoio do prédio", igual na visita e no evento. A sala fica no pedido, pelo conflito. */
final readonly class ApoioDoPredio
{
    public string $pessoas;
    public ?bool $estacionamento;
    public string $placas;
    public ?int $alimentacaoId;
    public string $dadosContabeis;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->pessoas = CamposDoFormulario::texto($campos, 'pessoas');
        $this->estacionamento = CamposDoFormulario::simOuNao($campos, 'estacionamento');
        $placas = $this->estacionamento === true ? CamposDoFormulario::texto($campos, 'placas') : '';
        $this->placas = Placa::linhas($placas) ?? $placas;
        $this->alimentacaoId = CamposDoFormulario::id($campos, 'alimentacao_id');
        $this->dadosContabeis = CamposDoFormulario::texto($campos, 'dados_contabeis');
    }

    /** @return array<string, mixed> */
    public function paraColunas(): array
    {
        return [
            'pessoas' => $this->pessoas,
            'placas' => $this->placas,
            'alimentacao_id' => $this->alimentacaoId,
            'dados_contabeis' => $this->dadosContabeis,
        ];
    }
}
