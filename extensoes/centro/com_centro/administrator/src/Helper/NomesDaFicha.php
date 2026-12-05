<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * RN-119: a ficha do painel e as páginas "Minhas" mostram o nome atual de cada campo, e o campo desligado que o
 * pedido preencheu continua na ficha com a marca "campo desligado em <data>"; sem valor, ele some. Os valores
 * guardados não mudam. Chave fora do catálogo (Enviado, Solicitante) fica como está.
 */
final class NomesDaFicha
{
    public function __construct(
        private readonly ?ConfiguracaoEfetiva $configuracao,
        private readonly ?string $bloco = null,
    ) {
    }

    public static function de(string $formulario): self
    {
        return new self((CentroComponent::instancia()->formularios()->consultar())($formulario));
    }

    /** Os campos de um bloco: no pedido administrativo, as chaves se repetem entre os tipos. */
    public function bloco(string $bloco): self
    {
        return new self($this->configuracao, $bloco);
    }

    public function tem(string $campo): bool
    {
        return $this->campo($campo) !== null;
    }

    /** O nome atual, escapado, ou o texto da chave de hoje. */
    public function nome(string $campo, string $chave): string
    {
        $digitado = $this->campo($campo)?->rotuloDigitado;

        return $digitado === null ? Text::_($chave) : htmlspecialchars($digitado, ENT_QUOTES, 'UTF-8');
    }

    /** RN-147: o nome atual do campo pelo rótulo do catálogo; fora dele (pedido antigo), o texto da reserva. */
    public function nomePelaChave(string $campo, string $reserva): string
    {
        $efetivo = $this->campo($campo);

        return $efetivo === null ? Text::_($reserva) : $this->nome($campo, $efetivo->catalogo->rotulo);
    }

    /** O nome, com a marca do campo desligado embaixo. */
    public function rotulo(string $campo, string $chave): string
    {
        $marca = $this->marca($campo);

        return $this->nome($campo, $chave)
            . ($marca === '' ? '' : '<small class="d-block text-muted fw-normal">' . $marca . '</small>');
    }

    /** "campo desligado em 05/12/2026", no fuso de quem vê; vazio se o campo aparece. */
    public function marca(string $campo): string
    {
        return self::marcaDe($this->campo($campo));
    }

    private static function marcaDe(?CampoEfetivo $campo): string
    {
        $desligadoEm = $campo?->desligadoEm;

        return $desligadoEm === null ? '' : Text::sprintf(
            'COM_CENTRO_FICHA_DESLIGADO_EM',
            HTMLHelper::_('date', $desligadoEm->format('Y-m-d H:i:s'), 'd/m/Y')
        );
    }

    /**
     * As linhas da ficha com o nome atual, sem as de campo desligado que o pedido não preencheu.
     *
     * @param array<string, array{string, string}> $linhas por campo: chave de idioma e valor já em HTML
     * @return list<array{string, string}> rótulo e valor em HTML (dois campos podem ter o mesmo nome)
     */
    public function linhas(array $linhas): array
    {
        $ficha = [];
        foreach ($linhas as $campo => [$chave, $valor]) {
            if ($valor !== '' || $this->aparece($campo)) {
                $ficha[] = [$this->rotulo($campo, $chave), $valor];
            }
        }

        return $ficha;
    }

    /**
     * Os campos do formulário do painel (Joomla Form) com o nome atual e a marca; o desligado sem valor some. Dos
     * blocos comuns, só o Solicitante: os campos de Visitantes não estão no formulário da visita.
     *
     * @param array<string, string> $campos campo do formulário do painel por campo do catálogo, quando diferem
     */
    public function noFormulario(Form $form, array $campos = []): void
    {
        foreach ($this->configuracao?->blocos() ?? [] as [$bloco, $efetivos]) {
            foreach (in_array($bloco->comum, [null, 'solicitante'], true) ? $efetivos : [] as $efetivo) {
                $this->ajustarCampo($form, $efetivo, $campos[$efetivo->chave()] ?? $efetivo->chave());
            }
        }
    }

    private function ajustarCampo(Form $form, CampoEfetivo $efetivo, string $nome): void
    {
        if ($form->getField($nome) === false) {
            return;
        }
        $valor = $form->getValue($nome);
        if (!$efetivo->aparece && ($valor === null || $valor === '' || $valor === [])) {
            $form->removeField($nome);

            return;
        }
        $marca = self::marcaDe($efetivo);
        if ($efetivo->rotuloDigitado !== null || $marca !== '') {
            $rotulo = $efetivo->rotuloDigitado === null ? Text::_((string) $form->getFieldAttribute($nome, 'label'))
                : htmlspecialchars($efetivo->rotuloDigitado, ENT_QUOTES, 'UTF-8');
            $form->setFieldAttribute($nome, 'label', $rotulo . ($marca === '' ? '' : ' (' . $marca . ')'));
        }
    }

    private function aparece(string $campo): bool
    {
        return $this->campo($campo)->aparece ?? true;
    }

    private function campo(string $chave): ?CampoEfetivo
    {
        if ($this->configuracao === null) {
            return null;
        }

        return $this->bloco === null
            ? $this->configuracao->campo($chave)
            : $this->configuracao->campoDoBloco($this->bloco, $chave);
    }
}
