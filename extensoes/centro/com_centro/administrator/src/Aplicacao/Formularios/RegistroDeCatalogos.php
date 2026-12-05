<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;

/** Os catálogos dos formulários, na ordem da lista do painel (RF-63): formulários primeiro, blocos comuns depois. */
final class RegistroDeCatalogos
{
    /** As chaves dos catálogos comuns, que outros formulários usam como bloco (RN-116). */
    public const COMUNS = ['solicitante', 'visitantes'];

    /** @param list<Catalogo> $catalogos */
    public function __construct(private readonly array $catalogos)
    {
    }

    /** @return list<Catalogo> */
    public function todos(): array
    {
        return $this->catalogos;
    }

    public function catalogo(string $chave): ?Catalogo
    {
        foreach ($this->catalogos as $catalogo) {
            if ($catalogo->chave === $chave) {
                return $catalogo;
            }
        }

        return null;
    }

    public static function ehComum(string $chave): bool
    {
        return in_array($chave, self::COMUNS, true);
    }
}
