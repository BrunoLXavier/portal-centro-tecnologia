<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * RN-179: o "Outro" no fim da lista e o texto que ele abre. O texto vai dentro do invólucro do campo (AjudaNoCampo) e
 * o formulario-site.js o mostra, o liga e o torna obrigatório só com "Outro" escolhido; fechado, não vai no envio.
 */
final class OpcaoOutro
{
    /** @return array{valor: string, texto: string, definicao: string} a linha que fecha a lista */
    public static function linha(): array
    {
        return [
            'valor' => RespostaOutro::VALOR,
            'texto' => Text::_('COM_CENTRO_SITE_OUTRO'),
            'definicao' => Text::_('COM_CENTRO_SITE_OUTRO_DEFINICAO'),
        ];
    }

    /**
     * O texto, escondido até o script ver "Outro" escolhido (ou aberto, quando o envio voltou com ele).
     *
     * @param string $nome o nome do controle da lista, como "jform[sala_id]"; o texto vai em "jform[sala_id_outro]"
     */
    public static function texto(string $nome, Lista $lista, TextoDoOutro $texto): string
    {
        $nomeDoTexto = substr($nome, 0, -1) . '_outro]';
        $id = trim((string) preg_replace('/\W+/', '_', $nomeDoTexto), '_');
        $varios = $lista->deVarias();
        $atributos = ' class="form-control' . ($texto->erro === '' ? '' : ' is-invalid') . '" id="' . $id
            . '" name="' . htmlspecialchars($nomeDoTexto) . '"' . ($texto->aberto() ? ' required' : ' disabled');
        $campo = $varios
            ? '<textarea' . $atributos . ' rows="3">' . htmlspecialchars($texto->valor) . '</textarea>'
            : '<input type="text"' . $atributos . ' maxlength="' . RespostaOutro::TAMANHO . '" value="'
                . htmlspecialchars($texto->valor) . '">';

        return '<div class="centro-pedido__revela centro-outro" data-outro="' . htmlspecialchars($nome) . '"'
            . ($texto->aberto() ? '' : ' hidden') . '><label for="' . $id . '">'
            . Text::_('COM_CENTRO_SITE_OUTRO_' . strtoupper($lista->value)) . ' *</label>'
            // A classe vem antes de form-text: a ajuda do campo de cima continua sendo desenhada (comAjuda).
            . '<div class="centro-outro__ajuda form-text">'
            . Text::_($varios ? 'COM_CENTRO_SITE_OUTRO_AJUDA_VARIOS' : 'COM_CENTRO_SITE_OUTRO_AJUDA') . '</div>'
            . $campo . $texto->erro . '</div>';
    }
}
