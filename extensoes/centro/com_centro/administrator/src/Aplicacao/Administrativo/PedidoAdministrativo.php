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

/**
 * O pedido administrativo enviado pelo site (RN-105): Solicitante, Coordenação (RN-134) e o tipo, que abre o
 * caminho. As respostas do caminho chegam em jform[caminho][...], para não se misturar com os campos do
 * Solicitante, e só o caminho do tipo escolhido é lido (foco da revisão 1), no bloco do tipo na configuração do
 * formulário (RN-114). O Centro de custo aceita só os ligados à coordenação ou à unidade, quando há (RN-137).
 */
final readonly class PedidoAdministrativo
{
    /** Campo escondido que só robôs preenchem (RN-23), como nos outros formulários. */
    public const ARMADILHA = 'site_web';

    public bool $caiuNaArmadilha;
    public Solicitante $solicitante;
    /** RN-134: o nome como estava no envio; '' quando a unidade não tem coordenação cadastrada. */
    public string $coordenacao;
    /** RN-134: a referência da coordenação escolhida; null sem coordenação. */
    public ?int $coordenacaoId;
    public bool $coordenacaoValida;
    public ?TipoAdministrativo $tipo;
    public Respostas $respostas;

    /**
     * @param array<string, mixed> $campos os campos do formulário
     */
    public function __construct(
        public array $campos,
        RegistroDeCaminhos $caminhos,
        OpcoesDoAdministrativo $opcoes,
        ?ConfiguracaoEfetiva $configuracao = null,
    ) {
        $this->caiuNaArmadilha = CamposDoFormulario::texto($campos, self::ARMADILHA) !== '';
        $this->solicitante = new Solicitante($campos);
        $validas = $opcoes->coordenacoesDa($this->solicitante->unidadeId);
        $escolhida = (int) CamposDoFormulario::texto($campos, 'coordenacao');
        $this->coordenacaoValida = $validas === [] || isset($validas[$escolhida]);
        $this->coordenacaoId = $validas !== [] && $this->coordenacaoValida ? $escolhida : null;
        $this->coordenacao = $this->coordenacaoId === null ? '' : $validas[$this->coordenacaoId];
        $tipo = TipoAdministrativo::tryFrom(CamposDoFormulario::texto($campos, 'tipo'));
        $caminho = $tipo === null ? null : $caminhos->caminho($tipo);
        $this->tipo = $caminho === null ? null : $tipo;
        $entrada = is_array($campos['caminho'] ?? null) ? $campos['caminho'] : [];
        $ids = $opcoes->idsPara($this->solicitante->unidadeId, $this->coordenacaoId);
        $leitura = new Leitura($entrada, $ids, $configuracao);
        $leitura->noBloco($this->tipo === null ? '' : $this->tipo->value);
        $caminho?->ler($leitura);
        $this->respostas = $leitura->respostas();
    }

    /** @return array<string, string> mensagem por campo; os do caminho como "caminho.<campo>" */
    public function erros(): array
    {
        $erros = $this->solicitante->erros();
        if (!$this->coordenacaoValida) {
            $erros['coordenacao'] = 'Escolha a coordenação na lista.';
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
