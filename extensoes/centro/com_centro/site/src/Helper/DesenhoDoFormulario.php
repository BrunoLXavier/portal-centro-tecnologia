<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Closure;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * O que os leiautes do site leem da configuração (RN-114, RN-116, RN-117): a ordem dos blocos e dos campos, o nome,
 * a ajuda e os atributos. Sem ajuste num campo, devolve o que o leiaute já passava, e o HTML fica o de hoje (foco 1).
 * O texto digitado pela administração sai sempre escapado (foco 5).
 */
final class DesenhoDoFormulario
{
    public function __construct(private readonly ConfiguracaoEfetiva $configuracao)
    {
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
                $html .= $campo->aparece && isset($trechos[$campo->chave()]) ? $trechos[$campo->chave()]() : '';
                unset($trechos[$campo->chave()]);
            }
        }

        return $html . implode('', array_map(static fn (Closure $trecho): string => $trecho(), $trechos));
    }

    public function aparece(string $campo): bool
    {
        return $this->campo($campo)->aparece ?? true;
    }

    public function obrigatorio(string $campo, bool $padrao): bool
    {
        $efetivo = $this->campo($campo);

        return $efetivo === null || !$efetivo->mudado ? $padrao : $efetivo->obrigatorio;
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

    public function ajuda(string $campo, string $chave): string
    {
        $digitada = $this->campo($campo)?->ajudaDigitada;

        return $digitada === null ? Text::_($chave) : htmlspecialchars($digitada, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Os atributos do campo desenhado à mão: sem ajuste, os de hoje; com ajuste, os de hoje sem required, maxlength,
     * min e max, mais os da configuração.
     */
    public function atributos(string $campo, string $deHoje): string
    {
        $efetivo = $this->campo($campo);
        if ($efetivo === null || !$efetivo->mudado) {
            return $deHoje;
        }
        $outros = trim((string) preg_replace('/\s*\b(required|(maxlength|min|max)="[^"]*")/', '', $deHoje));

        return trim($outros . self::limites($efetivo) . ($efetivo->obrigatorio ? ' required' : ''));
    }

    private static function limites(CampoEfetivo $campo): string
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
        return $this->configuracao->campo($chave);
    }
}
