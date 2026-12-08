<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Firjan\Component\Centro\Administrator\Extension\ComposicaoDosOutros;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * RF-78: a ficha do painel mostra "Outro: <texto>" no campo em que o pedido escolheu "Outro". Os campos têm o nome do
 * site (tipo_id, cargo_id, sala_id, hub...), como o caso de uso os guardou.
 */
final class OutrosDaFicha
{
    /** @param array<string, RespostaOutro> $respostas */
    private function __construct(private readonly array $respostas)
    {
    }

    public static function de(string $formulario, int $pedidoId): self
    {
        return new self($pedidoId > 0
            ? ComposicaoDosOutros::respostas()->doPedido(new OrigemDaSugestao($formulario, $pedidoId))
            : []);
    }

    public function tem(string $campo): bool
    {
        return isset($this->respostas[$campo]);
    }

    /** "Outro: a, b", escapado; vazio quando o campo não teve "Outro". */
    public function texto(string $campo): string
    {
        $resposta = $this->respostas[$campo] ?? null;

        return $resposta === null ? '' : Text::sprintf(
            'COM_CENTRO_FICHA_OUTRO',
            htmlspecialchars($resposta->texto(), ENT_QUOTES, 'UTF-8')
        );
    }

    /** A nota abaixo do campo de um formulário editável (a ficha da visita); vazia sem "Outro". */
    public function nota(string $campo): string
    {
        return $this->tem($campo) ? '<p class="small text-muted">' . $this->texto($campo) . '</p>' : '';
    }

    /** Junta o "Outro" aos nomes escolhidos do campo, separados por vírgula. */
    public function junto(string $campo, string $nomes): string
    {
        return implode(', ', array_filter([$nomes, $this->texto($campo)], static fn (string $x): bool => $x !== ''));
    }
}
