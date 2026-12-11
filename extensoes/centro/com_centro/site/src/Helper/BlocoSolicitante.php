<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\WebAsset\WebAssetManager;

\defined('_JEXEC') or die;

/**
 * O bloco "Solicitante", que abre todos os formulários do site (RN-55): nome, unidade solicitante (com "Outra",
 * RN-56), cargo, e-mail e telefone, nessa ordem. Pedir visita, Pedir evento, Enviar notícia e Pedir manutenção
 * desenham o mesmo bloco. Com login e perfil completo, o script mostra só a linha-resumo com "Corrigir" (RN-130).
 */
final class BlocoSolicitante
{
    private ?DesenhoDoFormulario $desenho = null;

    private string $junto = '';

    /** RN-130: com erro num destes, os campos ficam abertos. */
    private const DO_RESUMO = ['nome', 'unidade_id', 'unidade_nome', 'cargo_id', 'email', 'telefone'];

    /**
     * @param array<string, string> $valores valor de cada campo, sem escapar; coordenacao_nome entra no resumo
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
     * Um campo que vem da conta e anda com o Solicitante: escondido junto com os campos quando há a linha-resumo e
     * aberto por "Corrigir" (chamado 114, a Coordenação do Pedido administrativo, RN-144).
     */
    public function juntar(string $html): self
    {
        $this->junto = $html;

        return $this;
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
            'cargo_id' => fn (): string => $this->cargo($cargos),
            'email' => fn (): string
                => $this->texto('email', 'COM_CENTRO_PEDIDO_EMAIL', true, 'type="email" maxlength="150"'),
            'telefone' => fn (): string
                => $this->texto(
                    'telefone',
                    'COM_CENTRO_PEDIDO_TELEFONE',
                    false,
                    'type="tel" maxlength="30" data-formato="telefone"'
                ),
        ];
        $campos = $desenho === null ? implode('', array_map(static fn ($trecho): string => $trecho(), $trechos))
            : $desenho->campos(Solicitante::COMUM, $trechos);
        $campos .= $this->junto;

        $titulo = Text::_('COM_CENTRO_SITE_SOLICITANTE');

        $cabecalho = $desenho === null ? '<h2>' . $titulo . '</h2>'
            : $desenho->cabecalhoDoBloco(Solicitante::COMUM, $titulo);

        $resumo = $this->resumo($unidades, $cargos);

        return $cabecalho . $resumo
            . ($resumo === '' ? $campos : '<div data-solicitante-campos>' . $campos . '</div>')
            . '<p class="small">' . Text::_($this->quemVe) . '</p>';
    }

    /**
     * RN-130: a linha-resumo, só com login, com nome, unidade, cargo e e-mail preenchidos e sem erro neles. Vai
     * escondida; o script a mostra e esconde os campos, que continuam no envio. Sem script, nada muda.
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string}> $unidades com "Outra"
     * @param list<array{valor: string, texto: string, definicao?: ?string}> $cargos
     */
    private function resumo(array $unidades, array $cargos): string
    {
        $usuario = Factory::getApplication()->getIdentity();
        $valor = fn (string $chave): string => trim($this->valores[$this->nome($chave)] ?? '');
        $textoDe = static fn (array $opcoes, string $valor): string
            => (string) (array_column($opcoes, 'texto', 'valor')[$valor] ?? '');
        $unidade = $valor('unidade_id') === Solicitante::OUTRA ? $valor('unidade_nome')
            : $textoDe($unidades, $valor('unidade_id'));
        $cargo = $textoDe($cargos, $valor('cargo_id'));
        $comErro = array_intersect(array_map($this->nome(...), self::DO_RESUMO), array_keys($this->erros)) !== [];
        $faltaTelefone = $valor('telefone') === '' && ($this->desenho?->obrigatorio('telefone', false) ?? false);
        $falta = in_array('', [$valor('nome'), $unidade, $cargo, $valor('email')], true) || $faltaTelefone;
        if ($usuario === null || $usuario->guest || $comErro || $falta) {
            return '';
        }
        $detalhes = implode(' · ', array_filter([$cargo, $valor('email'), $valor('telefone')]));
        // RN-144: no Pedido administrativo, a coordenação da conta vem depois da unidade.
        $unidade = implode(', ', array_filter([$unidade, trim($this->valores['coordenacao_nome'] ?? '')]));

        return '<div class="solicitante-resumo" data-solicitante-resumo hidden><div class="solicitante-resumo__linha">'
            . '<div><b ' . DadoPessoal::ATRIBUTO . '>' . htmlspecialchars($valor('nome')) . '</b>, '
            . htmlspecialchars($unidade) . '<span ' . DadoPessoal::ATRIBUTO . '>' . htmlspecialchars($detalhes)
            . '</span></div>'
            . '<button type="button" class="btn btn-link" data-corrigir-solicitante>'
            . Text::_('COM_CENTRO_SITE_SOLICITANTE_CORRIGIR') . '</button></div>'
            . '<p class="form-text mb-0">' . Text::_('COM_CENTRO_SITE_SOLICITANTE_DA_CONTA') . '</p></div>';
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

    /**
     * RN-179: o cargo termina com "Outro", que abre "Qual cargo?".
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string}> $cargos
     */
    private function cargo(array $cargos): string
    {
        $outro = new TextoDoOutro(
            $this->valores['cargo_id_outro'] ?? '',
            $this->erro('cargo_id_outro'),
            ($this->valores['cargo_id'] ?? '') === RespostaOutro::VALOR
        );

        return AjudaNoCampo::por(
            $this->escolha('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', [...$cargos, OpcaoOutro::linha()]),
            OpcaoOutro::texto('jform[cargo_id]', Lista::Cargos, $outro)
        );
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
// RN-130: com o resumo, os campos se escondem (e vão no envio); Corrigir os abre de novo.
document.addEventListener('DOMContentLoaded', () => {
    const resumo = document.querySelector('[data-solicitante-resumo]');
    const campos = document.querySelector('[data-solicitante-campos]');
    if (!resumo || !campos) {
        return;
    }
    resumo.hidden = false;
    campos.hidden = true;
    resumo.querySelector('[data-corrigir-solicitante]').addEventListener('click', () => {
        resumo.hidden = true;
        campos.hidden = false;
        campos.querySelector('input, select')?.focus();
    });
});
JS);
    }
}
