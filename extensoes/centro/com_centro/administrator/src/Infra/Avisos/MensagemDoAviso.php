<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Avisos;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * Um aviso por e-mail pronto para sair: assunto, uma frase, as linhas de rótulo e valor e o botão do painel. Com
 * $corpo (o texto que a administração escreveu, já em parágrafos), ele toma o lugar dos três (RN-121).
 */
final readonly class MensagemDoAviso
{
    /** @param array<string, string> $linhas valor por chave de idioma do rótulo, sem escapar */
    public function __construct(
        public string $para,
        public string $assunto,
        public string $frase,
        public array $linhas,
        public string $caminhoNoPainel,
        public string $botao = 'COM_CENTRO_SITE_AVISO_ABRIR',
        public ?string $corpo = null,
    ) {
    }

    /** O endereço da ficha no painel. */
    public function link(): string
    {
        return Uri::root() . 'administrator/' . $this->caminhoNoPainel;
    }

    /** O corpo em HTML simples, que os leitores de e-mail mostram sem folha de estilo externa. */
    public function html(string $link): string
    {
        $linhas = '';
        foreach ($this->linhas as $rotulo => $valor) {
            $linhas .= '<tr><td style="color:#5b6b80;padding:2px 12px 2px 0">' . htmlspecialchars(Text::_($rotulo))
                . '</td><td style="padding:2px 0">' . htmlspecialchars($valor) . '</td></tr>';
        }

        $conteudo = $this->corpo !== null ? '<p>' . $this->corpo . '</p>'
            : '<p>' . htmlspecialchars($this->frase) . '</p><table>' . $linhas . '</table>'
            . '<p><a href="' . htmlspecialchars($link) . '" style="display:inline-block;background:#2b3fa6;'
            . 'color:#fff;padding:9px 14px;text-decoration:none">' . Text::_($this->botao) . '</a></p>';

        return '<div style="font-family:Arial,sans-serif;font-size:14px;color:#1c2430">' . $conteudo
            . '<p style="font-size:12px;color:#5b6b80">' . Text::_('COM_CENTRO_SITE_AVISO_AUTOMATICO') . '</p></div>';
    }
}
