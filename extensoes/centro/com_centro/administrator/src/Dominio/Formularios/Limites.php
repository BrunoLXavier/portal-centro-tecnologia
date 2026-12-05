<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** Limites de um campo (RN-114, RN-118); nulo é "sem esse limite". */
final readonly class Limites
{
    public const CHAVES = ['caracteres', 'minimo', 'maximo', 'arquivos', 'megabytes'];

    public function __construct(
        public ?int $caracteres = null,
        public ?int $minimo = null,
        public ?int $maximo = null,
        public ?int $arquivos = null,
        public ?int $megabytes = null,
    ) {
    }

    /** @param array<string, mixed> $valores */
    public static function deValores(array $valores): self
    {
        $lidos = [];
        foreach (self::CHAVES as $chave) {
            $valor = $valores[$chave] ?? null;
            $lidos[$chave] = is_int($valor) || (is_string($valor) && ctype_digit($valor)) ? (int) $valor : null;
        }

        return new self(...$lidos);
    }

    /** @return array<string, int> só as chaves com valor */
    public function valores(): array
    {
        return array_filter(get_object_vars($this), 'is_int');
    }

    /** O ajuste vence onde não é nulo. */
    public function comAjuste(self $ajuste): self
    {
        return self::deValores($ajuste->valores() + $this->valores());
    }

    /** O menor de cada chave; no mínimo, o maior. Chave sem valor aqui continua sem valor. */
    public function limitadoA(self $teto): self
    {
        $proprios = $this->valores();
        foreach ($teto->valores() as $chave => $valorDoTeto) {
            if (isset($proprios[$chave])) {
                $proprios[$chave] = $chave === 'minimo'
                    ? max($proprios[$chave], $valorDoTeto)
                    : min($proprios[$chave], $valorDoTeto);
            }
        }

        return self::deValores($proprios);
    }

    /** @param list<string> $chaves */
    public function so(array $chaves): self
    {
        return self::deValores(array_intersect_key($this->valores(), array_flip($chaves)));
    }
}
