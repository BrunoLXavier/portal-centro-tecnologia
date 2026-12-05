<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Joomla\CMS\Language\Text;
use Joomla\CMS\WebAsset\WebAssetManager;

\defined('_JEXEC') or die;

/**
 * O bloco "Solicitante", que abre todos os formulários do site (RN-55): nome, unidade solicitante (com "Outra",
 * RN-56), cargo, e-mail e telefone, nessa ordem. Pedir visita, Pedir evento, Enviar notícia e Pedir manutenção
 * desenham o mesmo bloco.
 */
final class BlocoSolicitante
{
    private ?DesenhoDoFormulario $desenho = null;

    /**
     * @param array<string, string> $valores valor de cada campo, sem escapar
     * @param array<string, string> $erros mensagem por nome de campo
     * @param string $campoDoNome "demandante" na visita e no evento, "nome" nos demais
     * @param string $quemVe a chave do aviso de quem vê os dados, que muda com a equipe que atende
     */
    public function __construct(
        private readonly array $valores,
        private readonly array $erros,
        private readonly string $campoDoNome = 'nome',
        private readonly string $quemVe = 'COM_CENTRO_PEDIDO_DADOS_SO_ADMINISTRACAO',
    ) {
    }

    /**
     * @param list<array{valor: string, texto: string, definicao?: ?string}> $unidades
     * @param list<array{valor: string, texto: string, definicao?: ?string}> $cargos
     * @param ?DesenhoDoFormulario $desenho o bloco comum pela configuração (RN-116); sem ele, o de hoje
     */
    public function html(
        array $unidades,
        array $cargos,
        WebAssetManager $recursos,
        ?DesenhoDoFormulario $desenho = null
    ): string {
        self::registrarScript($recursos);
        $this->desenho = $desenho;
        $unidades[] = ['valor' => Solicitante::OUTRA, 'texto' => Text::_('COM_CENTRO_SITE_UNIDADE_OUTRA')];
        $outra = ($this->valores['unidade_id'] ?? '') === Solicitante::OUTRA;
        $trechos = [
            'nome' => fn (): string
                => $this->texto('nome', 'COM_CENTRO_PEDIDO_NOME', true, 'maxlength="150" autocomplete="name"'),
            'unidade_id' => fn (): string => $this->escolha('unidade_id', 'COM_CENTRO_PEDIDO_UNIDADE', $unidades),
            'unidade_nome' => fn (): string => '<div class="centro-pedido__revela" data-unidade-outra'
                . ($outra ? '' : ' hidden') . '>'
                . $this->texto('unidade_nome', 'COM_CENTRO_SITE_UNIDADE_QUAL', true, 'maxlength="150"') . '</div>',
            'cargo_id' => fn (): string => $this->escolha('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', $cargos),
            'email' => fn (): string
                => $this->texto('email', 'COM_CENTRO_PEDIDO_EMAIL', true, 'type="email" maxlength="150"'),
            'telefone' => fn (): string
                => $this->texto('telefone', 'COM_CENTRO_PEDIDO_TELEFONE', false, 'type="tel" maxlength="30"'),
        ];
        $campos = $desenho === null ? implode('', array_map(static fn ($trecho): string => $trecho(), $trechos))
            : $desenho->campos(Solicitante::COMUM, $trechos);

        $titulo = Text::_('COM_CENTRO_SITE_SOLICITANTE');

        $cabecalho = $desenho === null ? '<h2>' . $titulo . '</h2>'
            : $desenho->cabecalhoDoBloco(Solicitante::COMUM, $titulo);

        return $cabecalho
            . $campos
            . '<p class="small">' . Text::_($this->quemVe) . '</p>';
    }

    /** O nome do campo no formulário: o nome de quem pede é "demandante" na visita e no evento. */
    private function nome(string $chave): string
    {
        return $chave === 'nome' ? $this->campoDoNome : $chave;
    }

    private function texto(string $chave, string $rotulo, bool $obrigatorio, string $extra): string
    {
        $nome = $this->nome($chave);
        $id = 'jform_' . $nome;
        $tipo = str_contains($extra, 'type=') ? '' : 'type="text" ';
        [$texto, $obrigatorio, $extra] = $this->ajustado($chave, $rotulo, $obrigatorio, $extra);

        return '<div class="control-group"><label for="' . $id . '">' . $texto . ($obrigatorio ? ' *' : '')
            . '</label><input class="form-control' . (isset($this->erros[$nome]) ? ' is-invalid' : '') . '" '
            . $tipo . 'id="' . $id . '" name="jform[' . $nome . ']" value="'
            . htmlspecialchars($this->valores[$nome] ?? '') . '" ' . $extra . '>'
            . $this->erro($nome) . '</div>';
    }

    /**
     * Nome, obrigatoriedade e atributos depois dos ajustes do painel; sem ajuste, os de hoje.
     *
     * @return array{string, bool, string}
     */
    private function ajustado(string $chave, string $rotulo, bool $obrigatorio, string $extra): array
    {
        $obrigatorio = $this->desenho?->obrigatorio($chave, $obrigatorio) ?? $obrigatorio;
        $extra = ($obrigatorio ? 'required ' : '') . $extra;

        return [
            $this->desenho?->rotulo($chave, $rotulo) ?? Text::_($rotulo),
            $obrigatorio,
            $this->desenho?->atributos($chave, $extra) ?? $extra,
        ];
    }

    /** @param list<array{valor: string, texto: string, definicao?: ?string}> $opcoes */
    private function escolha(string $nome, string $chave, array $opcoes): string
    {
        $texto = $this->desenho?->texto($nome, $chave) ?? Text::_($chave);
        $vazio = $this->desenho?->vazio($nome, '') ?? '';

        return Escolha::campo($nome, $texto, $opcoes, $this->valores[$nome] ?? '', $vazio, $this->erro($nome));
    }

    private function erro(string $nome): string
    {
        return isset($this->erros[$nome])
            ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">'
                . htmlspecialchars($this->erros[$nome]) . '</div>'
            : '';
    }

    /** "Qual unidade?" só com "Outra"; fechado, o campo não vai no envio (o showon não acompanha os rádios). */
    private static function registrarScript(WebAssetManager $recursos): void
    {
        $recursos->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const bloco = document.querySelector('[data-unidade-outra]');
    if (!bloco) {
        return;
    }
    const campos = [...document.querySelectorAll('[name="jform[unidade_id]"]')];
    const mostrar = () => {
        const escolhida = campos.find((campo) => campo.tagName === 'SELECT' || campo.checked)?.value ?? '';
        bloco.hidden = escolhida !== 'outra';
        bloco.querySelectorAll('input').forEach((campo) => { campo.disabled = bloco.hidden; });
    };
    campos.forEach((campo) => campo.addEventListener('change', mostrar));
    mostrar();
});
JS);
    }
}
