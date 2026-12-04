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
     */
    public function html(array $unidades, array $cargos, WebAssetManager $recursos): string
    {
        self::registrarScript($recursos);
        $unidades[] = ['valor' => Solicitante::OUTRA, 'texto' => Text::_('COM_CENTRO_SITE_UNIDADE_OUTRA')];
        $outra = ($this->valores['unidade_id'] ?? '') === Solicitante::OUTRA;

        return '<h2>' . Text::_('COM_CENTRO_SITE_SOLICITANTE') . '</h2>'
            . $this->texto($this->campoDoNome, 'COM_CENTRO_PEDIDO_NOME', true, 'maxlength="150" autocomplete="name"')
            . $this->escolha('unidade_id', 'COM_CENTRO_PEDIDO_UNIDADE', $unidades)
            . '<div class="centro-pedido__revela" data-unidade-outra' . ($outra ? '' : ' hidden') . '>'
            . $this->texto('unidade_nome', 'COM_CENTRO_SITE_UNIDADE_QUAL', true, 'maxlength="150"') . '</div>'
            . $this->escolha('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', $cargos)
            . $this->texto('email', 'COM_CENTRO_PEDIDO_EMAIL', true, 'type="email" maxlength="150"')
            . $this->texto('telefone', 'COM_CENTRO_PEDIDO_TELEFONE', false, 'type="tel" maxlength="30"')
            . '<p class="small">' . Text::_($this->quemVe) . '</p>';
    }

    private function texto(string $nome, string $chave, bool $obrigatorio, string $extra): string
    {
        $id = 'jform_' . $nome;
        $tipo = str_contains($extra, 'type=') ? '' : 'type="text" ';

        return '<div class="control-group"><label for="' . $id . '">' . Text::_($chave) . ($obrigatorio ? ' *' : '')
            . '</label><input class="form-control' . (isset($this->erros[$nome]) ? ' is-invalid' : '') . '" '
            . $tipo . 'id="' . $id . '" name="jform[' . $nome . ']" value="'
            . htmlspecialchars($this->valores[$nome] ?? '') . '"' . ($obrigatorio ? ' required ' : ' ') . $extra . '>'
            . $this->erro($nome) . '</div>';
    }

    /** @param list<array{valor: string, texto: string, definicao?: ?string}> $opcoes */
    private function escolha(string $nome, string $chave, array $opcoes): string
    {
        return Escolha::campo($nome, Text::_($chave), $opcoes, $this->valores[$nome] ?? '', '', $this->erro($nome));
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
