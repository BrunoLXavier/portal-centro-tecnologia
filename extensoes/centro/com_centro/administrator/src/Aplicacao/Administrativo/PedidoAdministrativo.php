<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegistroDeCaminhos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Respostas;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * O pedido administrativo enviado pelo site (RN-105): Solicitante, Plataforma e o tipo, que abre o caminho. As
 * respostas do caminho chegam em jform[caminho][...], para não se misturar com os campos do Solicitante, e só o
 * caminho do tipo escolhido é lido (foco da revisão 1), no bloco do tipo na configuração do formulário (RN-114).
 */
final readonly class PedidoAdministrativo
{
    /** Campo escondido que só robôs preenchem (RN-23), como nos outros formulários. */
    public const ARMADILHA = 'site_web';

    public bool $caiuNaArmadilha;
    public Solicitante $solicitante;
    public ?int $plataformaId;
    public ?TipoAdministrativo $tipo;
    public Respostas $respostas;

    /**
     * @param array<string, mixed> $campos os campos do formulário
     * @param array<string, list<int>> $opcoes os ids ativos por lista
     */
    public function __construct(
        public array $campos,
        RegistroDeCaminhos $caminhos,
        array $opcoes,
        ?ConfiguracaoEfetiva $configuracao = null,
    ) {
        $this->caiuNaArmadilha = CamposDoFormulario::texto($campos, self::ARMADILHA) !== '';
        $this->solicitante = new Solicitante($campos);
        $plataforma = CamposDoFormulario::id($campos, 'plataforma_id');
        $valida = in_array($plataforma, $opcoes[Lista::Plataformas->value] ?? [], true);
        $this->plataformaId = $valida ? $plataforma : null;
        $tipo = TipoAdministrativo::tryFrom(CamposDoFormulario::texto($campos, 'tipo'));
        $caminho = $tipo === null ? null : $caminhos->caminho($tipo);
        $this->tipo = $caminho === null ? null : $tipo;
        $entrada = is_array($campos['caminho'] ?? null) ? $campos['caminho'] : [];
        $leitura = new Leitura($entrada, $opcoes, $configuracao);
        $leitura->noBloco($this->tipo === null ? '' : $this->tipo->value);
        $caminho?->ler($leitura);
        $this->respostas = $leitura->respostas();
    }

    /** @return array<string, string> mensagem por campo; os do caminho como "caminho.<campo>" */
    public function erros(): array
    {
        $erros = $this->solicitante->erros();
        if ($this->plataformaId === null) {
            $erros['plataforma_id'] = 'Escolha a plataforma na lista.';
        }
        if ($this->tipo === null) {
            $erros['tipo'] = 'Escolha o tipo de solicitação.';
        }
        foreach ($this->respostas->erros as $campo => $mensagem) {
            $erros['caminho.' . $campo] = $mensagem;
        }

        return $erros;
    }
}
