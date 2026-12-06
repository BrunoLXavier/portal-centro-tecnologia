<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Closure;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoSimples;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\TextosDoFormulario;
use Joomla\CMS\Language\Text;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * O que os leiautes do site leem da configuração (RN-114, RN-116, RN-117): a ordem dos blocos e dos campos, o nome,
 * a ajuda e os atributos. Sem ajuste num campo, devolve o que o leiaute já passava, e o HTML fica o de hoje (foco 1).
 * O texto digitado pela administração sai sempre escapado (foco 5).
 */
final class DesenhoDoFormulario
{
    private ?TextoConfigurado $textos = null;

    /** @var array<string, true> os campos cuja ajuda o leiaute já desenhou, para campos() pôr só as que faltam */
    private static array $ajudasDesenhadas = [];

    /** @param ?string $bloco com bloco, os campos são os dele: no pedido administrativo, as chaves se repetem */
    public function __construct(
        private readonly ConfiguracaoEfetiva $configuracao,
        private readonly ?string $bloco = null,
    ) {
    }

    /** O desenho do formulário do catálogo pela chave, com os ajustes salvos. */
    public static function de(string $formulario): self
    {
        $configuracao = (CentroComponent::instancia()->formularios()->consultar())($formulario);
        if ($configuracao === null) {
            throw new RuntimeException("Formulário sem catálogo: {$formulario}.");
        }

        return new self($configuracao);
    }

    /** O desenho só dos campos de um bloco (um tipo do pedido administrativo, "Entrega e dados contábeis"). */
    public function bloco(string $chave): self
    {
        return new self($this->configuracao, $chave);
    }

    public function comum(string $chave): ?self
    {
        $comum = $this->configuracao->comum($chave);

        return $comum === null ? null : new self($comum);
    }

    /**
     * Os trechos de cada bloco, na ordem efetiva; o bloco sem trecho fica de fora.
     *
     * @param array<string, Closure(): string> $trechos por chave do bloco
     */
    public function blocos(array $trechos): string
    {
        $html = '';
        foreach ($this->configuracao->blocos() as [$bloco]) {
            $html .= isset($trechos[$bloco->chave]) ? $trechos[$bloco->chave]() : '';
        }

        return $html;
    }

    /** Os textos da página que a administração mudou neste formulário (RN-121). */
    public function textos(): TextoConfigurado
    {
        return $this->textos ??= TextoConfigurado::de($this->configuracao->catalogo->chave);
    }

    /** O título do bloco: o que a administração escreveu (escapado) ou o de hoje, já traduzido (RN-121). */
    public function tituloDoBloco(string $bloco, string $deHoje): string
    {
        $titulo = $this->configuracao->tituloDoBloco($bloco);

        return $titulo === null ? $deHoje : htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    }

    /** A introdução do bloco em parágrafos (RN-123); sem introdução, vazio, e o HTML fica o de hoje. */
    public function introducaoDoBloco(string $bloco): string
    {
        $introducao = $this->configuracao->introducaoDoBloco($bloco);

        return $introducao === null ? '' : '<p class="centro-pedido__intro">'
            . TextoSimples::paragrafos($introducao, [], 'centro-pedido__intro') . '</p>';
    }

    /** O h2 do bloco seguido da introdução, para os leiautes que montam o bloco numa string. */
    public function cabecalhoDoBloco(string $bloco, string $deHoje): string
    {
        return '<h2>' . $this->tituloDoBloco($bloco, $deHoje) . '</h2>' . $this->introducaoDoBloco($bloco);
    }

    /**
     * Os trechos dos campos do bloco que aparecem, na ordem efetiva. Trecho de chave que o catálogo não tem vai no
     * fim, para nada sumir em silêncio.
     *
     * @param array<string, Closure(): string> $trechos por chave do campo
     */
    public function campos(string $bloco, array $trechos): string
    {
        $html = '';
        foreach ($this->configuracao->blocos() as [$doCatalogo, $campos]) {
            if ($doCatalogo->chave !== $bloco) {
                continue;
            }
            foreach ($campos as $campo) {
                $html .= $campo->aparece && isset($trechos[$campo->chave()])
                    ? $this->comAjuda($campo, $trechos[$campo->chave()]) : '';
                unset($trechos[$campo->chave()]);
            }
        }

        return $html . implode('', array_map(static fn (Closure $trecho): string => $trecho(), $trechos));
    }

    public function aparece(string $campo): bool
    {
        return $this->campo($campo)->aparece ?? true;
    }

    /** Obrigatório só muda quando a administração o mudou; o leiaute sabe as regras de hoje (Alta e Urgente). */
    public function obrigatorio(string $campo, bool $padrao): bool
    {
        return $this->obrigatorioMudado($this->campo($campo)) ?? $padrao;
    }

    /** O nome digitado, escapado, ou o texto da chave que o leiaute usa hoje. */
    public function rotulo(string $campo, string $chave): string
    {
        $digitado = $this->campo($campo)?->rotuloDigitado;

        return $digitado === null ? Text::_($chave) : htmlspecialchars($digitado, ENT_QUOTES, 'UTF-8');
    }

    /** Como rotulo(), sem escapar: para quem escapa ao desenhar (Escolha). */
    public function texto(string $campo, string $chave): string
    {
        return $this->campo($campo)->rotuloDigitado ?? Text::_($chave);
    }

    /**
     * A opção vazia da Escolha, que decide se ela é obrigatória: '' exige; o campo que a administração tornou
     * opcional ganha "Não informar".
     */
    public function vazio(string $campo, string $deHoje): string
    {
        if ($this->obrigatorio($campo, $deHoje === '')) {
            return '';
        }

        return $deHoje === '' ? Text::_('COM_CENTRO_SITE_NAO_INFORMAR') : $deHoje;
    }

    /** Se a administração deu outro nome ao campo: então nenhum script troca o nome na tela. */
    public function renomeado(string $campo): bool
    {
        return $this->campo($campo)?->rotuloDigitado !== null;
    }

    /** Os limites efetivos do campo (RN-118), para o leiaute que os mostra ou conta. */
    public function limites(string $campo): ?Limites
    {
        return $this->campo($campo)?->limites;
    }

    /**
     * Os limites só quando a administração mexeu no campo: sem ajuste, vale o que o leiaute já mostrava, mesmo que o
     * teto do servidor seja menor (foco 1).
     */
    public function limitesAjustados(string $campo): ?Limites
    {
        $efetivo = $this->campo($campo);

        return $efetivo !== null && $efetivo->mudado ? $efetivo->limites : null;
    }

    public function ajuda(string $campo, string $chave): string
    {
        self::$ajudasDesenhadas[$campo] = true;
        $efetivo = $this->campo($campo);
        if ($efetivo?->ajudaDigitada !== null) {
            return htmlspecialchars($efetivo->ajudaDigitada, ENT_QUOTES, 'UTF-8');
        }

        // RN-146: sem chave do leiaute, a ajuda padrão do catálogo.
        return $chave !== '' || $efetivo === null
            ? Text::_($chave)
            : TextosDoFormulario::ajudaPadrao($efetivo->catalogo);
    }

    /**
     * Os atributos do campo desenhado à mão: sem ajuste, os de hoje; com ajuste, os de hoje com maxlength, min e max
     * da configuração e, se a administração mudou o obrigatório, com ou sem required.
     */
    public function atributos(string $campo, string $deHoje): string
    {
        $efetivo = $this->campo($campo);
        if ($efetivo === null || !$efetivo->mudado) {
            return $deHoje;
        }
        $obrigatorio = $this->obrigatorioMudado($efetivo);
        $tirar = '(maxlength|min|max)="[^"]*"' . ($obrigatorio === null ? '' : '|required');
        $outros = trim((string) preg_replace('/\s*\b(' . $tirar . ')/', '', $deHoje));

        return trim($outros . self::atributosDosLimites($efetivo) . ($obrigatorio === true ? ' required' : ''));
    }

    /**
     * RN-129: a ajuda configurada aparece em todo campo; o que o leiaute não desenha com ajuda() (escolhas, campos do
     * Joomla, os feitos à mão) a ganha logo abaixo. Sem ajuda digitada, o HTML fica o de hoje.
     *
     * @param Closure(): string $trecho
     */
    private function comAjuda(CampoEfetivo $campo, Closure $trecho): string
    {
        unset(self::$ajudasDesenhadas[$campo->chave()]);
        $html = $trecho();
        if ($html === '' || isset(self::$ajudasDesenhadas[$campo->chave()])) {
            return $html;
        }
        // RN-146: sem texto digitado, a ajuda padrão do catálogo, se o leiaute não desenhou uma linha de ajuda.
        $texto = $campo->ajudaDigitada === null
            ? (str_contains($html, 'class="form-text') ? '' : TextosDoFormulario::ajudaPadrao($campo->catalogo))
            : htmlspecialchars($campo->ajudaDigitada, ENT_QUOTES, 'UTF-8');
        if ($texto === '') {
            return $html;
        }

        $ajuda = '<div class="form-text">' . $texto . '</div>';
        // Campo que só aparece com outra resposta, ou numa coluna da grade: a ajuda vai dentro do invólucro, para
        // sumir junto com o campo e ficar sob ele (chamado 116), sem virar uma linha a mais na grade.
        $envolvido = preg_match('/^<div class="(centro-pedido__revela|col-)/', $html) === 1
            && str_ends_with($html, '</div>');

        return $envolvido ? substr($html, 0, -6) . $ajuda . '</div>' : $html . $ajuda;
    }

    private function obrigatorioMudado(?CampoEfetivo $efetivo): ?bool
    {
        return $efetivo === null || $efetivo->obrigatorio === $efetivo->catalogo->obrigatorio
            ? null
            : $efetivo->obrigatorio;
    }

    private static function atributosDosLimites(CampoEfetivo $campo): string
    {
        $limites = $campo->limites;

        return match ($campo->catalogo->tipo) {
            TipoDeCampo::Texto, TipoDeCampo::TextoLongo => $limites->caracteres === null ? ''
                : ' maxlength="' . $limites->caracteres . '"',
            TipoDeCampo::Numero => ($limites->minimo === null ? '' : ' min="' . $limites->minimo . '"')
                . ($limites->maximo === null ? '' : ' max="' . $limites->maximo . '"'),
            default => '',
        };
    }

    private function campo(string $chave): ?CampoEfetivo
    {
        return $this->bloco === null
            ? $this->configuracao->campo($chave)
            : $this->configuracao->campoDoBloco($this->bloco, $chave);
    }
}
