<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoSimples;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/**
 * Os textos que a administração mudou num formulário (RN-121). Sem mudança, devolve o que o leiaute já passava, e o
 * HTML fica o de hoje. Com mudança, o TextoSimples faz o HTML (RN-122, RN-123).
 */
final class TextoConfigurado
{
    /** @param array<string, string> $mudados o texto de cada chave que a administração mudou */
    public function __construct(private readonly array $mudados)
    {
    }

    public static function de(string $formulario): self
    {
        $mudados = [];
        foreach (CentroComponent::instancia()->formularios()->textos()->doFormulario($formulario) as $texto) {
            $mudados[$texto->chave] = $texto->texto;
        }

        return new self($mudados);
    }

    /**
     * Para o título: uma linha só, sem link.
     *
     * @param array<string, string> $valores por marcador, sem as chaves
     */
    public function linha(string $chave, string $deHoje, array $valores = []): string
    {
        if (!isset($this->mudados[$chave])) {
            return $deHoje;
        }

        return TextoSimples::linha($this->mudados[$chave], $valores);
    }

    /**
     * Para o conteúdo de um <p class="$classe"> do leiaute: os parágrafos seguintes abrem outro <p> com a mesma classe.
     *
     * @param array<string, string> $valores por marcador, sem as chaves
     */
    public function corpo(string $chave, string $deHoje, string $classe, array $valores = []): string
    {
        if (!isset($this->mudados[$chave])) {
            return $deHoje;
        }

        return TextoSimples::paragrafos($this->mudados[$chave], $valores, $classe);
    }

    /**
     * A introdução da página que hoje não tem uma (Pedir visita, Pedir evento): vazia sem mudança, para o HTML ficar
     * o de hoje; com mudança, os parágrafos com a classe das faixas.
     */
    public function introducao(): string
    {
        return isset($this->mudados['introducao'])
            ? '<p class="centro-pedido__prazo">' . $this->corpo('introducao', '', 'centro-pedido__prazo') . "</p>\n    "
            : '';
    }

    /** O texto mudado como a administração o escreveu, para um script trocar os marcadores; nulo sem mudança. */
    public function modelo(string $chave): ?string
    {
        return $this->mudados[$chave] ?? null;
    }
}
