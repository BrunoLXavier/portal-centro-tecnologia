<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

/**
 * RN-179: o "Outro" de uma lista num pedido. Em lista de uma escolha, um item; em lista de várias, um item por linha.
 * Cada item vira uma sugestão pendente da lista (RN-04).
 */
final readonly class RespostaOutro
{
    /** Valor da opção "Outro" que o site põe no fim da lista; não é uma opção cadastrada. */
    public const VALOR = 'outro';

    /** Cabe na coluna `texto` das sugestões. */
    public const TAMANHO = 150;

    /** @param list<string> $itens sem vazios nem repetidos */
    private function __construct(public Lista $lista, public string $campo, public array $itens)
    {
    }

    public static function doTexto(Lista $lista, string $campo, string $texto, bool $varios): self
    {
        $linhas = $varios ? (preg_split('/\R/u', $texto) ?: []) : [$texto];

        return self::deItens($lista, $campo, $linhas);
    }

    /** @param list<string> $itens */
    public static function deItens(Lista $lista, string $campo, array $itens): self
    {
        $limpos = [];
        foreach ($itens as $item) {
            $item = trim((string) preg_replace('/\s+/u', ' ', $item));
            if ($item !== '' && !in_array($item, $limpos, true)) {
                $limpos[] = $item;
            }
        }

        return new self($lista, $campo, $limpos);
    }

    /** Escolher "Outro" sem dizer qual não vale (RN-179: o texto é obrigatório). */
    public function vazia(): bool
    {
        return $this->itens === [];
    }

    /** Cada item cabe numa sugestão. */
    public function cabe(): bool
    {
        foreach ($this->itens as $item) {
            if (mb_strlen($item) > self::TAMANHO) {
                return false;
            }
        }

        return true;
    }

    /** Para mostrar na ficha e no e-mail (RF-78): os itens separados por vírgula. */
    public function texto(): string
    {
        return implode(', ', $this->itens);
    }
}
