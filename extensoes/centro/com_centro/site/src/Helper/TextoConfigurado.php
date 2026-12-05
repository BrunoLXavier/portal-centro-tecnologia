<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\Marcadores;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/**
 * Os textos que a administração mudou num formulário (RN-121). Sem mudança, devolve o que o leiaute já passava, e o
 * HTML fica o de hoje. Com mudança, o texto é simples (RN-123): sai escapado, linha em branco separa parágrafos,
 * quebra simples vira <br> e endereço vira link; os marcadores viram os valores, também escapados (RN-122).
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

        return self::comValores((string) preg_replace('/\s*\n\s*/', ' ', $this->mudados[$chave]), $valores);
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

        return self::paragrafos($this->mudados[$chave], $valores, $classe);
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

    /**
     * RN-123: o texto com os parágrafos separados por "</p><p class=...>", para ir dentro de um <p> do leiaute.
     *
     * @param array<string, string> $valores
     */
    public static function paragrafos(string $texto, array $valores, string $classe): string
    {
        $partes = preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $texto))) ?: [];
        $html = array_map(
            static fn (string $parte): string => nl2br(self::comValores(trim($parte), $valores), false),
            $partes
        );

        $abre = $classe === '' ? '<p>' : '<p class="' . htmlspecialchars($classe, ENT_QUOTES, 'UTF-8') . '">';

        return implode('</p>' . $abre, $html);
    }

    /** @param array<string, string> $valores */
    private static function comValores(string $texto, array $valores): string
    {
        $escapados = array_map(
            static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8'),
            $valores
        );

        return self::comLinks(Marcadores::trocar(htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $escapados));
    }

    /** Endereço começado por http://, https:// ou www. vira link; a pontuação do fim fica fora dele. */
    private static function comLinks(string $html): string
    {
        return (string) preg_replace_callback(
            '~\b(?:https?://|www\.)[^\s<]+?(?=[.,;:!?)]*(?:\s|<|$))~u',
            static function (array $achado): string {
                $endereco = str_starts_with($achado[0], 'www.') ? 'https://' . $achado[0] : $achado[0];

                return '<a href="' . $endereco . '">' . $achado[0] . '</a>';
            },
            $html
        );
    }
}
