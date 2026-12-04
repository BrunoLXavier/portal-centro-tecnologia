<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** O bloco "Quem pede", igual na visita e no evento (RN-22, RN-24, RN-26, RN-27). */
final readonly class QuemPede
{
    public string $demandante;
    public ?int $cargoId;
    public string $email;
    public string $telefone;
    public ?int $unidadeId;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->demandante = CamposDoFormulario::texto($campos, 'demandante');
        $this->cargoId = CamposDoFormulario::id($campos, 'cargo_id');
        $this->email = CamposDoFormulario::texto($campos, 'email');
        $this->telefone = CamposDoFormulario::texto($campos, 'telefone');
        $this->unidadeId = CamposDoFormulario::id($campos, 'unidade_id');
    }

    /** @return array<string, mixed> */
    public function paraColunas(): array
    {
        return [
            'demandante' => $this->demandante,
            'cargo_id' => $this->cargoId,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'unidade_id' => $this->unidadeId,
        ];
    }
}
