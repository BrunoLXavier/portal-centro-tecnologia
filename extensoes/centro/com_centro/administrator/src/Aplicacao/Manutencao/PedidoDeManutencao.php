<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;

/** Os campos de "Pedir manutenção" como vêm do site (RN-57, RN-58), depois do bloco Solicitante (RN-55). */
final readonly class PedidoDeManutencao
{
    /** Nome do campo escondido que só robôs preenchem (RN-23). */
    public const ARMADILHA = 'site_web';

    private const DESCRICAO_MAXIMA = 5000;
    private const EQUIPAMENTO_MAXIMO = 255;

    public Solicitante $solicitante;
    public ?TipoDeServico $tipo;
    public string $descricao;
    public string $equipamento;
    public ?Prioridade $prioridade;
    /** Vazia quando a prioridade não pede (Baixa e Média). */
    public string $justificativa;
    public bool $caiuNaArmadilha;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(public array $campos)
    {
        $this->solicitante = new Solicitante($campos);
        $this->tipo = TipoDeServico::tryFrom(CamposDoFormulario::texto($campos, 'tipo'));
        $this->descricao = CamposDoFormulario::texto($campos, 'descricao');
        $this->equipamento = CamposDoFormulario::texto($campos, 'equipamento');
        $this->prioridade = Prioridade::tryFrom(CamposDoFormulario::texto($campos, 'prioridade'));
        $this->justificativa = $this->prioridade?->pedeJustificativa() === true
            ? CamposDoFormulario::texto($campos, 'justificativa')
            : '';
        $this->caiuNaArmadilha = CamposDoFormulario::texto($campos, self::ARMADILHA) !== '';
    }

    /** @return array<string, string> mensagem por nome de campo */
    public function erros(): array
    {
        $erros = $this->solicitante->erros();
        if ($this->tipo === null) {
            $erros['tipo'] = 'Escolha o tipo de serviço.';
        }
        if ($this->descricao === '' || mb_strlen($this->descricao) > self::DESCRICAO_MAXIMA) {
            $erros['descricao'] = 'Descreva a demanda, com até 5000 caracteres.';
        }
        if (mb_strlen($this->equipamento) > self::EQUIPAMENTO_MAXIMO) {
            $erros['equipamento'] = 'Use até 255 caracteres.';
        }
        if ($this->prioridade === null) {
            $erros['prioridade'] = 'Escolha a prioridade.';
        } elseif ($this->prioridade->exigeJustificativa() && $this->justificativa === '') {
            $erros['justificativa'] = 'Diga por que é urgente.';
        } elseif (mb_strlen($this->justificativa) > self::DESCRICAO_MAXIMA) {
            $erros['justificativa'] = 'Use até 5000 caracteres.';
        }

        return $erros;
    }
}
